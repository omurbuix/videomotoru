package main

import (
	"context"
	"errors"
	"fmt"
	"log"
	"os"
	"path/filepath"
	"strconv"
	"sync"
	"time"
)

// Isci sırayı izler: klip al, indir, motora ver, sonucu gönder.
type Isci struct {
	mu    sync.Mutex
	kok   string
	ayar  Ayar
	panel *Panel
	arac  *Araclar
	motor Motor
	gpu   string
	d     Durum
	uyan  chan struct{}
	haber chan struct{} // Durum değişti, panele hemen bildir
}

// Durum pencerede görünen hal.
type Durum struct {
	Bagli     bool    `json:"bagli"`
	Hesap     string  `json:"hesap"`
	Ad        string  `json:"ad"`
	Gpu       string  `json:"gpu"`
	Motor     string  `json:"motor"`
	Surum     string  `json:"surum"`
	YeniSurum string  `json:"yeni_surum"`
	Hazir     bool    `json:"hazir"`
	Mesaj     string  `json:"mesaj"`
	Hata      string  `json:"hata"`
	Bekleyen  int     `json:"bekleyen"`
	Duraklat  bool    `json:"duraklat"`
	Klip      string  `json:"klip"`
	Yuzde     float64 `json:"yuzde"`
	Kalan     int     `json:"kalan"`
	Biten     int     `json:"biten"`
	Baslat    bool    `json:"baslat"`
}

func (w *Isci) yaz(f func(d *Durum)) { w.mu.Lock(); f(&w.d); w.mu.Unlock() }
func (w *Isci) oku() Durum {
	w.mu.Lock()
	defer w.mu.Unlock()
	d := w.d
	d.Bagli, d.Hesap, d.Ad, d.Gpu, d.Motor, d.Surum, d.Baslat = w.ayar.Anahtar != "", w.ayar.Hesap, w.ayar.Ad, w.gpu, w.motor.Ad(), surum, w.ayar.Baslat
	return d
}
func (w *Isci) anahtar() string { w.mu.Lock(); defer w.mu.Unlock(); return w.ayar.Anahtar }
func (w *Isci) durt() {
	select {
	case w.uyan <- struct{}{}:
	default:
	}
}

// nabiz panele "açığım" der; anahtar silinmişse bağlantıyı bırakır.
func (w *Isci) nabiz(ctx context.Context) {
	for ctx.Err() == nil {
		if w.anahtar() != "" {
			d := w.oku()
			var c struct {
				Duraklat   bool
				Bekleyen   int
				Yeni_surum string
			}
			h := "0"
			if d.Hazir {
				h = "1"
			}
			m := d.Mesaj
			if d.Hata != "" {
				m = d.Hata
			}
			err := w.panel.yolla(ctx, "nabiz", map[string]string{"surum": surum, "gpu": d.Gpu, "motor": d.Motor, "hazir": h, "mesaj": m}, nil, &c)
			if hataKodu(err) == 401 {
				w.birak("Bu bilgisayar panelden kaldırılmış. Yeni kodla bağla.")
			} else if err == nil {
				w.yaz(func(d *Durum) {
					d.Duraklat, d.Bekleyen = c.Duraklat, c.Bekleyen
					if c.Yeni_surum != surum {
						d.YeniSurum = c.Yeni_surum
					}
				})
				if c.Bekleyen > 0 {
					w.durt()
				}
			}
		}
		select {
		case <-ctx.Done():
		case <-w.haber:
		case <-time.After(20 * time.Second):
		}
	}
}
func (w *Isci) bildir() {
	select {
	case w.haber <- struct{}{}:
	default:
	}
}
func (w *Isci) birak(m string) {
	w.mu.Lock()
	w.ayar.Anahtar, w.ayar.Hesap = "", ""
	ayarYaz(w.kok, w.ayar)
	w.d.Hata = m
	w.mu.Unlock()
}

func (w *Isci) calis(ctx context.Context) {
	for ctx.Err() == nil {
		// Araçlar ve motor hazır olmadan klip alınmaz.
		if !w.oku().Hazir {
			soyle := func(m string) { w.yaz(func(d *Durum) { d.Mesaj, d.Hata = m, "" }) }
			err := w.arac.Getir(ctx, "ffmpeg", soyle)
			if err == nil {
				err = w.motor.Hazirla(ctx, soyle)
			}
			if err != nil {
				log.Print("hazırlık: ", err)
				w.yaz(func(d *Durum) { d.Hata = err.Error() })
				bekle(ctx, time.Minute)
				continue
			}
			w.yaz(func(d *Durum) { d.Hazir, d.Mesaj, d.Hata = true, "", "" })
			w.bildir()
		}
		var c struct {
			Klip   *Klip
			Tekrar bool
		}
		if w.anahtar() != "" {
			if err := w.panel.yolla(ctx, "al", nil, nil, &c); err != nil && hataKodu(err) != 401 {
				w.yaz(func(d *Durum) { d.Hata = err.Error() })
			} else if err == nil {
				w.yaz(func(d *Durum) { d.Hata = "" })
			}
		}
		if c.Klip != nil {
			w.klip(ctx, c.Klip)
			continue
		}
		if c.Tekrar {
			continue
		}
		select {
		case <-ctx.Done():
		case <-w.uyan:
			bekle(ctx, 2*time.Second)
		case <-time.After(30 * time.Second):
		}
	}
}

func (w *Isci) klip(ust context.Context, k *Klip) {
	ctx, dur := context.WithCancelCause(ust)
	defer dur(nil)
	uyanikTut(true)
	defer uyanikTut(false)
	ad := fmt.Sprintf("%s, klip %d", k.Film, k.No)
	w.yaz(func(d *Durum) { d.Klip, d.Yuzde, d.Kalan, d.Hata = ad, 0, -1, "" })
	defer w.yaz(func(d *Durum) { d.Klip, d.Yuzde, d.Kalan = "", 0, -1 })

	var mu sync.Mutex
	asama, oran, motorBas := "indir", 0.0, time.Time{}
	var b Bilgi
	bitti := make(chan struct{})
	defer close(bitti)
	go func() { // İlerleme panele 4 saniyede bir gider; panel "bırak" derse iş durur.
		for {
			mu.Lock()
			a := map[string]string{"id": strconv.Itoa(k.ID), "is": k.Is, "asama": asama, "yuzde": fmt.Sprintf("%.1f", oran*100)}
			kalan := -1
			if g := time.Since(motorBas).Seconds(); asama == "isle" && oran > .02 && g > 5 {
				kalan = int(g/oran*(1-oran)) + 8
			} else if asama == "gonder" {
				kalan = 8
			}
			if b.En > 0 {
				a["en"], a["boy"], a["kare"] = strconv.Itoa(b.En), strconv.Itoa(b.Boy), strconv.Itoa(b.Kare)
			}
			y := oran * 100
			mu.Unlock()
			if kalan >= 0 {
				a["kalan"] = strconv.Itoa(kalan)
			}
			w.yaz(func(d *Durum) { d.Yuzde, d.Kalan = y, kalan })
			var c struct{ Devam bool }
			if err := w.panel.yolla(ctx, "ilerleme", a, nil, &c); (err == nil && !c.Devam) || hataKodu(err) == 401 {
				select {
				case <-bitti:
				default:
					dur(iptal)
				}
				return
			}
			select {
			case <-bitti:
				return
			case <-ctx.Done():
				return
			case <-time.After(4 * time.Second):
			}
		}
	}()

	bas := time.Now()
	err := func() error {
		d, err := os.MkdirTemp(w.arac.Gecici, "klip")
		if err != nil {
			return errors.New("geçici klasör açılamadı")
		}
		defer os.RemoveAll(d)
		if bos := bosYer(d); bos > 0 && bos < 6<<30 {
			return errors.New("bu bilgisayarın diskinde yer az, en az 6 GB boşalt")
		}
		g, c := filepath.Join(d, "giris."+k.Uzanti), filepath.Join(d, "cikti.mp4")
		if err := w.panel.indir(ctx, k, g); err != nil {
			return err
		}
		o, err := w.arac.Olc(ctx, g)
		if err != nil {
			return err
		}
		mu.Lock()
		b, asama, motorBas = o, "isle", time.Now()
		mu.Unlock()
		if max(o.En, o.Boy) >= 3840 {
			return kalici("bu klip zaten 4K")
		}
		if err := w.motor.Isle(ctx, Is{g, c, d, k.Tarz, o}, func(x float64) { mu.Lock(); oran = max(oran, min(x, 1)); mu.Unlock() }); err != nil {
			return err
		}
		if s, err := w.arac.Olc(ctx, c); err != nil || max(s.En, s.Boy) != 3840 || s.Sure < o.Sure*.9-.2 {
			return errors.New("çıkan klip eksik, yeniden denenecek")
		}
		mu.Lock()
		asama, oran = "gonder", 1
		mu.Unlock()
		return w.panel.gonder(ctx, k, c, w.motor.Ad(), int(time.Since(bas).Seconds()+1), func(float64) {})
	}()
	if ust.Err() != nil || errors.Is(err, iptal) || errors.Is(context.Cause(ctx), iptal) {
		log.Printf("%s bırakıldı", ad)
		return
	}
	if err != nil {
		log.Printf("%s olmadı: %v", ad, err)
		var h kaliciHata
		s := "0"
		if errors.As(err, &h) {
			s = "1"
		}
		w.panel.yolla(ust, "hata", map[string]string{"id": strconv.Itoa(k.ID), "is": k.Is, "mesaj": err.Error(), "kalici": s}, nil, nil)
		w.yaz(func(d *Durum) { d.Hata = ad + ": " + err.Error() })
		bekle(ust, 5*time.Second)
		return
	}
	log.Printf("%s 4K oldu, %s", ad, time.Since(bas).Round(time.Second))
	w.yaz(func(d *Durum) { d.Biten++ })
}
