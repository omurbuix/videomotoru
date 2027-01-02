package main

import (
	"archive/zip"
	"bytes"
	"context"
	"crypto/sha256"
	"encoding/hex"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"os"
	"os/exec"
	"path/filepath"
	"runtime"
	"strconv"
	"strings"
)

// Araclar: ffmpeg ve motor dosyaları. İlk açılışta resmi sayfalarından iner, özetleri tutmazsa kullanılmaz.
type Araclar struct {
	Kok, Gecici             string
	FFmpeg, FFprobe, Esrgan string
	kod                     []string
}

type paket struct{ adres, ozet, isaret string }

var paketler = map[string]paket{
	"ffmpeg/windows": {"https://github.com/GyanD/codexffmpeg/releases/download/7.1.1/ffmpeg-7.1.1-essentials_build.zip", "04861d3339c5ebe38b56c19a15cf2c0cc97f5de4fa8910e4d47e5e6404e4a2d4", "ffmpeg.exe"},
	"esrgan/windows": {"https://github.com/xinntao/Real-ESRGAN/releases/download/v0.2.5.0/realesrgan-ncnn-vulkan-20220424-windows.zip", "abc02804e17982a3be33675e4d471e91ea374e65b70167abc09e31acb412802d", "realesrgan-ncnn-vulkan.exe"},
	"esrgan/linux":   {"https://github.com/xinntao/Real-ESRGAN/releases/download/v0.2.5.0/realesrgan-ncnn-vulkan-20220424-ubuntu.zip", "e5aa6eb131234b87c0c51f82b89390f5e3e642b7b70f2b9bbe95b6a285a40c96", "realesrgan-ncnn-vulkan"},
}

func (a *Araclar) EsrganKlasor() string { return filepath.Dir(a.Esrgan) }

// Getir aracı hazır eder; yoksa indirir.
func (a *Araclar) Getir(ctx context.Context, ad string, soyle func(string)) error {
	koy := func(y string) {
		if ad == "ffmpeg" {
			a.FFmpeg, a.FFprobe = y, filepath.Join(filepath.Dir(y), strings.Replace(filepath.Base(y), "ffmpeg", "ffprobe", 1))
		} else {
			a.Esrgan = y
		}
	}
	p, var_ := paketler[ad+"/"+runtime.GOOS]
	if !var_ {
		y, err := exec.LookPath(ad)
		if err != nil {
			return fmt.Errorf("%s bulunamadı", ad)
		}
		koy(y)
		if p, err := exec.LookPath("ffprobe"); err == nil {
			a.FFprobe = p
		}
		return nil
	}
	d := filepath.Join(a.Kok, "arac", ad+"-"+p.ozet[:12])
	if y := bul(d, p.isaret); y != "" {
		koy(y)
		return nil
	}
	os.RemoveAll(d)
	z := filepath.Join(a.Gecici, ad+".zip")
	defer os.Remove(z)
	if err := indir(ctx, p, z, func(y int) {
		soyle(fmt.Sprintf("%s iniyor, %%%d", map[string]string{"ffmpeg": "Video aracı", "esrgan": "4K motoru"}[ad], y))
	}); err != nil {
		return err
	}
	y := d + ".yarim"
	os.RemoveAll(y)
	if err := ac(z, y); err != nil {
		return fmt.Errorf("%s açılamadı: %w", ad, err)
	}
	if err := os.Rename(y, d); err != nil {
		return err
	}
	if s := bul(d, p.isaret); s != "" {
		os.Chmod(s, 0o755)
		koy(s)
		return nil
	}
	return fmt.Errorf("%s paketi eksik", ad)
}

func bul(d, ad string) (y string) {
	filepath.WalkDir(d, func(p string, e os.DirEntry, err error) error {
		if err == nil && !e.IsDir() && e.Name() == ad {
			y = p
			return filepath.SkipAll
		}
		return nil
	})
	return
}

func indir(ctx context.Context, p paket, yol string, ilerle func(int)) error {
	r, err := http.NewRequestWithContext(ctx, "GET", p.adres, nil)
	if err != nil {
		return err
	}
	c, err := http.DefaultClient.Do(r)
	if err != nil {
		return errors.New("gerekli dosya indirilemedi, internet bağlantısını kontrol et")
	}
	defer c.Body.Close()
	if c.StatusCode != 200 {
		return fmt.Errorf("gerekli dosya indirilemedi (%d)", c.StatusCode)
	}
	f, err := os.Create(yol)
	if err != nil {
		return err
	}
	defer f.Close()
	h := sha256.New()
	var n int64
	son := -1
	b := make([]byte, 1<<20)
	for {
		k, e := c.Body.Read(b)
		if k > 0 {
			h.Write(b[:k])
			if _, err := f.Write(b[:k]); err != nil {
				return errors.New("diske yazılamadı, yer kalmamış olabilir")
			}
			n += int64(k)
			if y := int(n * 100 / max(c.ContentLength, 1)); y != son {
				son = y
				ilerle(y)
			}
		}
		if e == io.EOF {
			break
		}
		if e != nil {
			return errors.New("indirme yarıda kesildi")
		}
	}
	if hex.EncodeToString(h.Sum(nil)) != p.ozet {
		return errors.New("inen dosya beklenenle aynı değil, kullanılmadı")
	}
	return nil
}

func ac(z, d string) error {
	r, err := zip.OpenReader(z)
	if err != nil {
		return err
	}
	defer r.Close()
	for _, f := range r.File {
		y := filepath.Join(d, filepath.FromSlash(f.Name))
		if !strings.HasPrefix(y, filepath.Clean(d)+string(os.PathSeparator)) {
			return errors.New("paket içinde geçersiz yol")
		}
		if f.FileInfo().IsDir() {
			continue
		}
		if err := os.MkdirAll(filepath.Dir(y), 0o755); err != nil {
			return err
		}
		k, err := f.Open()
		if err != nil {
			return err
		}
		c, err := os.Create(y)
		if err == nil {
			_, err = io.Copy(c, k)
			c.Close()
		}
		k.Close()
		if err != nil {
			return err
		}
	}
	return nil
}

// calistir programı pencere açmadan, düşük öncelikle çalıştırır ve çıktısını döner.
func calistir(ctx context.Context, klasor, prog string, arg ...string) (string, error) {
	c := exec.CommandContext(ctx, prog, arg...)
	c.Dir = klasor
	gizle(c)
	var b bytes.Buffer
	s := &sonu{b: &b}
	c.Stdout, c.Stderr = s, s
	err := c.Run()
	return b.String(), err
}

// sonu çıktının yalnızca son bölümünü tutar; motor her kare için satır yazar.
type sonu struct{ b *bytes.Buffer }

func (s *sonu) Write(p []byte) (int, error) {
	s.b.Write(p)
	if s.b.Len() > 1<<16 {
		k := append([]byte(nil), s.b.Bytes()[s.b.Len()-1<<15:]...)
		s.b.Reset()
		s.b.Write(k)
	}
	return len(p), nil
}

func sonSatir(o string) string {
	l := strings.Split(strings.TrimSpace(strings.ReplaceAll(o, "\r", "\n")), "\n")
	s := strings.TrimSpace(l[len(l)-1])
	if r := []rune(s); len(r) > 160 {
		s = string(r[:160])
	}
	return s
}

// Kodlayici: kartın video birimi çalışıyorsa o, yoksa işlemci.
func (a *Araclar) Kodlayici(ctx context.Context) []string {
	if a.kod == nil {
		a.kod = []string{"-c:v", "libx264", "-preset", "medium", "-crf", "16"}
		nv := []string{"-c:v", "h264_nvenc", "-preset", "p6", "-tune", "hq", "-rc", "vbr", "-cq", "18", "-b:v", "0"}
		if _, err := calistir(ctx, "", a.FFmpeg, append(append([]string{"-loglevel", "error", "-f", "lavfi", "-i", "color=s=640x360:d=0.2"}, nv...), "-f", "null", "-")...); err == nil {
			a.kod = nv
		}
	}
	return a.kod
}

// Olc klibin ölçüsünü ffprobe ile okur. Yan çevrilmiş videoda en ile boy yer değiştirir.
func (a *Araclar) Olc(ctx context.Context, yol string) (Bilgi, error) {
	c := exec.CommandContext(ctx, a.FFprobe, "-v", "error", "-show_streams", "-show_format", "-of", "json", yol)
	gizle(c)
	o, err := c.Output()
	var j struct {
		Streams []struct {
			Codec_type, Avg_frame_rate, R_frame_rate, Duration string
			Width, Height                                      int
			Side_data_list                                     []struct{ Rotation float64 }
		}
		Format struct{ Duration string }
	}
	if err != nil || json.Unmarshal(o, &j) != nil {
		return Bilgi{}, kalici("klip açılamadı, dosya bozuk olabilir")
	}
	var b Bilgi
	for _, s := range j.Streams {
		if s.Codec_type == "audio" {
			b.Ses = true
		}
		if s.Codec_type != "video" || b.En > 0 || s.Avg_frame_rate == "0/0" {
			continue
		}
		b.En, b.Boy, b.FPS = s.Width, s.Height, s.Avg_frame_rate
		if x, _ := strconv.ParseFloat(s.Duration, 64); x > 0 {
			b.Sure = x
		}
		for _, d := range s.Side_data_list {
			if int(d.Rotation)%180 != 0 {
				b.En, b.Boy = b.Boy, b.En
			}
		}
	}
	if b.Sure == 0 {
		b.Sure, _ = strconv.ParseFloat(j.Format.Duration, 64)
	}
	var p, q float64
	if n, _ := fmt.Sscanf(b.FPS, "%f/%f", &p, &q); n == 2 && q > 0 {
		b.FPSSayi = p / q
	}
	if b.En < 16 || b.Boy < 16 || b.FPSSayi < 1 || b.FPSSayi > 240 || b.Sure <= 0 {
		return b, kalici("bu dosyada işlenecek görüntü yok")
	}
	b.Kare = int(b.Sure*b.FPSSayi + .5)
	return b, nil
}

// kalici: yeniden denemenin işe yaramayacağı hata.
type kaliciHata string

func (k kaliciHata) Error() string { return string(k) }
func kalici(s string) error        { return kaliciHata(s) }
