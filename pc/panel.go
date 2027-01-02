package main

import (
	"bytes"
	"context"
	"crypto/sha256"
	"encoding/hex"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"mime/multipart"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"strconv"
	"time"
)

// Panel ile konuşan taraf. Her istek bu bilgisayarın kendi anahtarıyla gider.
type Panel struct {
	Adres   string
	Anahtar func() string
}

type panelHata struct {
	kod   int
	metin string
}

func (h panelHata) Error() string { return h.metin }
func hataKodu(err error) int {
	var h panelHata
	if errors.As(err, &h) {
		return h.kod
	}
	return 0
}

var web = &http.Client{Timeout: 5 * time.Minute}

func (p *Panel) yolla(ctx context.Context, i string, alan map[string]string, dosya []byte, cevap any) error {
	var b bytes.Buffer
	w := multipart.NewWriter(&b)
	for k, v := range alan {
		w.WriteField(k, v)
	}
	if dosya != nil {
		f, _ := w.CreateFormFile("d", "p")
		f.Write(dosya)
	}
	w.Close()
	r, err := http.NewRequestWithContext(ctx, "POST", p.Adres+"/isci.php?i="+i, &b)
	if err != nil {
		return err
	}
	r.Header.Set("Content-Type", w.FormDataContentType())
	r.Header.Set("X-Isci", p.Anahtar())
	r.Header.Set("User-Agent", "FilmDeposu4K/"+surum)
	c, err := web.Do(r)
	if err != nil {
		return errors.New("panele ulaşılamıyor, internet bağlantısını kontrol et")
	}
	defer c.Body.Close()
	g, _ := io.ReadAll(io.LimitReader(c.Body, 1<<20))
	var d struct {
		Tamam bool
		Hata  string
		Konum *int64
	}
	if json.Unmarshal(g, &d) != nil {
		return panelHata{c.StatusCode, fmt.Sprintf("panel beklenmeyen yanıt verdi (%d)", c.StatusCode)}
	}
	if cevap != nil {
		json.Unmarshal(g, cevap)
	}
	if !d.Tamam {
		if d.Hata == "" {
			d.Hata = "panel isteği kabul etmedi"
		}
		return panelHata{c.StatusCode, d.Hata}
	}
	return nil
}

type Klip struct {
	ID     int
	Is     string
	No     int
	Tarz   string
	Boyut  int64
	Uzanti string
	Film   string
	Parca  int
}

var iptal = errors.New("klip sıradan çıkarıldı")

// indir klibi kaldığı yerden sürerek indirir.
func (p *Panel) indir(ctx context.Context, k *Klip, yol string) error {
	f, err := os.Create(yol)
	if err != nil {
		return errors.New("diske yazılamadı")
	}
	defer f.Close()
	var n int64
	for d := 0; n < k.Boyut; {
		r, _ := http.NewRequestWithContext(ctx, "GET", fmt.Sprintf("%s/isci.php?i=indir&id=%d&is=%s", p.Adres, k.ID, url.QueryEscape(k.Is)), nil)
		r.Header.Set("X-Isci", p.Anahtar())
		r.Header.Set("Range", fmt.Sprintf("bytes=%d-", n))
		c, err := (&http.Client{}).Do(r)
		if err == nil {
			if c.StatusCode == 410 || c.StatusCode == 401 {
				c.Body.Close()
				return iptal
			}
			if c.StatusCode == 206 {
				var y int64
				y, err = io.Copy(f, c.Body)
				n += y
				if y > 0 {
					d = 0
				}
			} else {
				err = panelHata{c.StatusCode, "klip indirilemedi"}
			}
			c.Body.Close()
		}
		if n >= k.Boyut {
			break
		}
		if d++; d > 6 {
			return errors.New("klip indirilemedi, bağlantı kopuyor")
		}
		if err := bekle(ctx, time.Duration(d*d)*time.Second); err != nil {
			return err
		}
	}
	if n != k.Boyut {
		return errors.New("klip eksik indi")
	}
	return nil
}

// gonder 4K klibi parçalar halinde yollar, son parçada özetini de verir.
func (p *Panel) gonder(ctx context.Context, k *Klip, yol, motor string, sn int, ilerle func(float64)) error {
	f, err := os.Open(yol)
	if err != nil {
		return err
	}
	defer f.Close()
	h := sha256.New()
	top, err := io.Copy(h, f)
	if err != nil {
		return err
	}
	oz := hex.EncodeToString(h.Sum(nil))
	parca := max(min(k.Parca, 12<<20), 1<<16)
	b := make([]byte, parca)
	var konum int64
	for d := 0; konum < top; {
		n, err := f.ReadAt(b, konum)
		if err != nil && err != io.EOF {
			return err
		}
		var c struct {
			Devam bool
			Konum *int64
		}
		err = p.yolla(ctx, "sonuc", map[string]string{"id": strconv.Itoa(k.ID), "is": k.Is, "konum": strconv.FormatInt(konum, 10), "toplam": strconv.FormatInt(top, 10), "ozet": oz, "motor": motor, "islem_sn": strconv.Itoa(sn)}, b[:n], &c)
		switch {
		case err == nil && !c.Devam, hataKodu(err) == 401:
			return iptal
		case err == nil:
			konum, d = *c.Konum, 0
			ilerle(float64(konum) / float64(top))
			continue
		case hataKodu(err) == 409 && c.Konum != nil:
			konum = *c.Konum
		case hataKodu(err) == 410:
			konum = 0
		}
		if d++; d > 8 {
			return fmt.Errorf("4K klip panele gönderilemedi: %w", err)
		}
		if err := bekle(ctx, time.Duration(d*d)*time.Second); err != nil {
			return err
		}
	}
	return nil
}

func bekle(ctx context.Context, s time.Duration) error {
	select {
	case <-ctx.Done():
		return ctx.Err()
	case <-time.After(s):
		return nil
	}
}

/* ---------- Ayar dosyası ---------- */

type Ayar struct {
	Anahtar string `json:"anahtar"`
	Hesap   string `json:"hesap"`
	Ad      string `json:"ad"`
	Motor   string `json:"motor"`
	Baslat  bool   `json:"baslat"`
}

func ayarOku(kok string) (a Ayar) {
	g, err := os.ReadFile(filepath.Join(kok, "ayar.json"))
	if err == nil {
		json.Unmarshal(g, &a)
	}
	return
}
func ayarYaz(kok string, a Ayar) error {
	g, _ := json.MarshalIndent(a, "", "  ")
	y := filepath.Join(kok, "ayar.json")
	if err := os.WriteFile(y+".yeni", g, 0o600); err != nil {
		return err
	}
	return os.Rename(y+".yeni", y)
}
