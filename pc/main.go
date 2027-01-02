// Film Deposu 4K: paneldeki klip sırasını bu bilgisayarın ekran kartıyla işler.
package main

import (
	"context"
	"log"
	"net"
	"net/http"
	"os"
	"os/exec"
	"os/signal"
	"path/filepath"
	"strconv"
	"strings"
	"time"
)

var surum = "gelistirme" // Derlerken yazılır

const kapi = "127.0.0.1:47850"

func main() {
	adres := "http://" + kapi
	l, err := net.Listen("tcp", kapi)
	if err != nil { // Zaten çalışıyor; penceresini göster
		tarayici(adres)
		return
	}
	kok := os.Getenv("FD_KOK")
	if kok == "" {
		d, err := os.UserCacheDir()
		if err != nil {
			log.Fatal(err)
		}
		kok = filepath.Join(d, "FilmDeposu4K")
	}
	gecici := filepath.Join(kok, "gecici")
	os.RemoveAll(gecici) // Yarıda kalan işin artıkları
	if err := os.MkdirAll(gecici, 0o755); err != nil {
		log.Fatal(err)
	}
	if f, err := os.Create(filepath.Join(kok, "kayit.txt")); err == nil {
		log.SetOutput(f)
	}
	w := &Isci{kok: kok, ayar: ayarOku(kok), arac: &Araclar{Kok: kok, Gecici: gecici}, uyan: make(chan struct{}, 1), haber: make(chan struct{}, 1)}
	w.panel = &Panel{Adres: "https://video.ticaretmotoru.com", Anahtar: w.anahtar}
	if a := os.Getenv("FD_ADRES"); a != "" {
		w.panel.Adres = strings.TrimRight(a, "/")
	}
	w.motor = motorSec(motorlar(w.arac), w.ayar.Motor)
	w.d = Durum{Kalan: -1, Mesaj: "Hazırlanıyor"}
	c := exec.Command("nvidia-smi", "--query-gpu=name", "--format=csv,noheader")
	gizle(c)
	if o, err := c.Output(); err == nil {
		w.gpu = strings.TrimSpace(strings.Split(string(o), "\n")[0])
	}
	ctx, dur := signal.NotifyContext(context.Background(), os.Interrupt)
	go http.Serve(l, w.arayuz())
	go w.nabiz(ctx)
	bitti := make(chan struct{})
	go func() { w.calis(ctx); close(bitti) }()
	if w.ayar.Anahtar == "" || len(os.Args) < 2 || os.Args[1] != "--sessiz" {
		tarayici(adres)
	}
	simge(ctx, dur, func() { tarayici(adres) }, func() string {
		d := w.oku()
		if d.Klip != "" {
			return "Film Deposu 4K: %" + strconv.Itoa(int(d.Yuzde))
		}
		return "Film Deposu 4K: hazır"
	})
	dur()
	select {
	case <-bitti:
	case <-time.After(5 * time.Second):
	}
}
