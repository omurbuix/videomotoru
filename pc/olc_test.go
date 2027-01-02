package main

import (
	"context"
	"os/exec"
	"path/filepath"
	"testing"
)

// Ölçüm, kare hızı kesirli, sesli ve yan çevrilmiş kliplerde de doğru olmalı.
func TestOlc(t *testing.T) {
	a := &Araclar{Kok: t.TempDir(), Gecici: t.TempDir()}
	if y, err := exec.LookPath("ffmpeg"); err != nil {
		t.Skip("ffmpeg yok")
	} else {
		a.FFmpeg = y
		a.FFprobe, _ = exec.LookPath("ffprobe")
	}
	y := filepath.Join(t.TempDir(), "k.mp4")
	if o, err := calistir(context.Background(), "", a.FFmpeg, "-f", "lavfi", "-i", "testsrc2=s=320x180:r=24000/1001:d=2", "-f", "lavfi", "-i", "sine=d=2", "-pix_fmt", "yuv420p", y); err != nil {
		t.Fatal(o)
	}
	b, err := a.Olc(context.Background(), y)
	if err != nil {
		t.Fatal(err)
	}
	if b.En != 320 || b.Boy != 180 || b.FPS != "24000/1001" || b.Kare < 47 || b.Kare > 49 || !b.Ses {
		t.Fatalf("%+v", b)
	}
}

func TestHedef(t *testing.T) {
	for _, x := range [][4]int{{1280, 720, 3840, 2160}, {1920, 1080, 3840, 2160}, {720, 1280, 2160, 3840}, {1024, 1024, 3840, 3840}, {854, 480, 3840, 2158}} {
		if e, b := hedef(x[0], x[1]); e != x[2] || b != x[3] {
			t.Errorf("%v: %dx%d", x, e, b)
		}
	}
}

func TestPaketYolu(t *testing.T) {
	u := &Ucretsiz{}
	for _, x := range []struct {
		en   int
		t, m string
		k, g int
	}{{1920, "cizgi", "realesr-animevideov3", 2, 0}, {1280, "cizgi", "realesr-animevideov3", 3, 0}, {720, "cizgi", "realesr-animevideov3", 4, 0}, {1280, "gercekci", "realesrgan-x4plus", 4, 0}, {1920, "gercekci", "realesrgan-x4plus", 4, 1280}} {
		if m, k, g := u.model(Is{Tarz: x.t, Bilgi: Bilgi{En: x.en, Boy: x.en * 9 / 16}}); m != x.m || k != x.k || g != x.g {
			t.Errorf("%+v: %s %d %d", x, m, k, g)
		}
	}
}
