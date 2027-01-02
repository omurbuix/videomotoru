package main

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"time"
)

// Ucretsiz motor: Real-ESRGAN (açık kaynak). Kareleri ayırır, büyütür, yeniden birleştirir.
type Ucretsiz struct {
	a    *Araclar
	kart string // Kullanılacak ekran kartının numarası
}

const dilimKare = 240 // Uzun klip diske sığsın diye bu kadar karelik dilimlerle işlenir

func (*Ucretsiz) Kod() string { return "ucretsiz" }
func (*Ucretsiz) Ad() string  { return "Real-ESRGAN" }

var kartSatiri = regexp.MustCompile(`(?m)^\[(\d+) ([^\]]+)\]`)

func (m *Ucretsiz) Hazirla(ctx context.Context, soyle func(string)) error {
	if err := m.a.Getir(ctx, "esrgan", soyle); err != nil {
		return err
	}
	// Küçük bir kareyle denenir: hem kart bulunur hem de sürücünün çalıştığı görülür.
	soyle("Ekran kartı deneniyor")
	d, err := os.MkdirTemp(m.a.Gecici, "dene")
	if err != nil {
		return err
	}
	defer os.RemoveAll(d)
	g, c := filepath.Join(d, "g.png"), filepath.Join(d, "c.png")
	if o, err := calistir(ctx, "", m.a.FFmpeg, "-y", "-loglevel", "error", "-f", "lavfi", "-i", "testsrc=s=64x64:d=1:r=1", "-frames:v", "1", g); err != nil {
		return fmt.Errorf("ffmpeg çalışmadı: %s", sonSatir(o))
	}
	o, err := calistir(ctx, m.a.EsrganKlasor(), m.a.Esrgan, "-i", g, "-o", c, "-n", "realesr-animevideov3", "-s", "2")
	m.kart = "0"
	for _, s := range kartSatiri.FindAllStringSubmatch(o, -1) {
		if strings.Contains(strings.ToUpper(s[2]), "NVIDIA") {
			m.kart = s[1]
			break
		}
	}
	if _, e := os.Stat(c); err != nil || e != nil {
		return fmt.Errorf("ekran kartı 4K motorunu açamadı, NVIDIA sürücüsünü güncelle (%s)", sonSatir(o))
	}
	return nil
}

// Model ve büyütme katı. Gerçekçi model her zaman 4 kat büyütür; fazlası 4K'ya indirilir.
func (m *Ucretsiz) model(is Is) (model string, kat int, girisEn int) {
	u := max(is.Bilgi.En, is.Bilgi.Boy)
	if is.Tarz == "cizgi" {
		return "realesr-animevideov3", min(4, max(2, (3840+u-1)/u)), 0
	}
	if u > 1280 { // Daha büyüğünü 4 kat büyütmek 4050'yi boşuna yorar
		return "realesrgan-x4plus", 4, 1280
	}
	return "realesrgan-x4plus", 4, 0
}

func (m *Ucretsiz) Isle(ctx context.Context, is Is, ilerle func(float64)) error {
	model, kat, kucult := m.model(is)
	en, boy := hedef(is.Bilgi.En, is.Bilgi.Boy)
	kod := m.a.Kodlayici(ctx)
	var liste strings.Builder
	toplam, biten := is.Bilgi.Kare, 0
	for no := 0; biten < toplam || no == 0; no++ {
		g, c := filepath.Join(is.Klasor, "g"), filepath.Join(is.Klasor, "c")
		for _, d := range []string{g, c} {
			os.RemoveAll(d)
			if err := os.MkdirAll(d, 0o755); err != nil {
				return err
			}
		}
		bas := no * dilimKare
		sz := fmt.Sprintf("fps=%s,select='between(n\\,%d\\,%d)'", is.Bilgi.FPS, bas, bas+dilimKare-1)
		if kucult > 0 {
			if is.Bilgi.En >= is.Bilgi.Boy {
				sz += fmt.Sprintf(",scale=%d:-2:flags=lanczos", kucult)
			} else {
				sz += fmt.Sprintf(",scale=-2:%d:flags=lanczos", kucult)
			}
		}
		if o, err := calistir(ctx, "", m.a.FFmpeg, "-y", "-loglevel", "error", "-i", is.Giris, "-map", "0:v:0", "-vf", sz, "-fps_mode", "passthrough", "-pix_fmt", "rgb24", filepath.Join(g, "%06d.png")); err != nil {
			return fmt.Errorf("klip karelere ayrılamadı: %s", sonSatir(o))
		}
		n := say(g)
		if n == 0 {
			break // Bildirilen kare sayısı gerçekten fazlaysa klip burada biter
		}
		izle, dur := context.WithCancel(ctx)
		go func(once int) {
			for izle.Err() == nil {
				ilerle(.96 * float64(once+say(c)) / float64(max(toplam, 1)))
				select {
				case <-izle.Done():
				case <-time.After(time.Second):
				}
			}
		}(biten)
		o, err := calistir(ctx, m.a.EsrganKlasor(), m.a.Esrgan, "-i", g, "-o", c, "-n", model, "-s", strconv.Itoa(kat), "-g", m.kart, "-f", "jpg")
		dur()
		if ctx.Err() != nil {
			return ctx.Err()
		}
		if err != nil || say(c) != n {
			return fmt.Errorf("4K motoru durdu (%d/%d kare): %s", say(c), n, sonSatir(o))
		}
		p := filepath.Join(is.Klasor, fmt.Sprintf("p%03d.mkv", no))
		arg := append([]string{"-y", "-loglevel", "error", "-framerate", is.Bilgi.FPS, "-i", filepath.Join(c, "%06d.jpg"), "-vf", fmt.Sprintf("scale=%d:%d:flags=lanczos:in_range=pc:out_range=tv:out_color_matrix=bt709,format=yuv420p", en, boy)}, kod...)
		arg = append(arg, "-color_primaries", "bt709", "-color_trc", "bt709", "-colorspace", "bt709", "-color_range", "tv", p)
		if o, err := calistir(ctx, "", m.a.FFmpeg, arg...); err != nil {
			return fmt.Errorf("kareler birleştirilemedi: %s", sonSatir(o))
		}
		fmt.Fprintf(&liste, "file '%s'\n", filepath.Base(p))
		biten += n
		if n < dilimKare {
			break
		}
	}
	if liste.Len() == 0 {
		return kalici("klipte görüntü bulunamadı")
	}
	l := filepath.Join(is.Klasor, "liste.txt")
	if err := os.WriteFile(l, []byte(liste.String()), 0o644); err != nil {
		return err
	}
	arg := []string{"-y", "-loglevel", "error", "-f", "concat", "-safe", "0", "-i", l}
	if is.Bilgi.Ses {
		arg = append(arg, "-i", is.Giris, "-map", "0:v:0", "-map", "1:a:0", "-c:a", "aac", "-b:a", "256k")
	}
	if o, err := calistir(ctx, "", m.a.FFmpeg, append(arg, "-c:v", "copy", "-movflags", "+faststart", is.Cikti)...); err != nil {
		return fmt.Errorf("klip tamamlanamadı: %s", sonSatir(o))
	}
	ilerle(1)
	return nil
}

func say(d string) int { l, _ := os.ReadDir(d); return len(l) }
