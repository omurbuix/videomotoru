package main

import (
	"context"
	_ "embed"
	"encoding/json"
	"net"
	"net/http"
	"strings"
	"time"
)

//go:embed arayuz.html
var sayfa []byte

// Pencere bu bilgisayarın tarayıcısında açılır, dışarıdan ulaşılmaz.
func (w *Isci) arayuz() http.Handler {
	m := http.NewServeMux()
	m.HandleFunc("GET /{$}", func(r http.ResponseWriter, _ *http.Request) {
		r.Header().Set("Content-Type", "text/html; charset=utf-8")
		r.Header().Set("Content-Security-Policy", "default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; frame-ancestors 'none'")
		r.Write(sayfa)
	})
	m.HandleFunc("GET /durum", func(r http.ResponseWriter, _ *http.Request) { cevap(r, 200, w.oku()) })
	m.HandleFunc("POST /esles", func(r http.ResponseWriter, q *http.Request) {
		var g struct{ Kod, Ad string }
		json.NewDecoder(http.MaxBytesReader(r, q.Body, 4096)).Decode(&g)
		var c struct{ Anahtar, Hesap string }
		x, k := context.WithTimeout(q.Context(), 30*time.Second)
		defer k()
		if err := w.panel.yolla(x, "esles", map[string]string{"kod": g.Kod, "ad": g.Ad}, nil, &c); err != nil {
			cevap(r, 422, map[string]string{"hata": err.Error()})
			return
		}
		w.mu.Lock()
		w.ayar.Anahtar, w.ayar.Hesap, w.ayar.Ad, w.ayar.Baslat = c.Anahtar, c.Hesap, strings.TrimSpace(g.Ad), true
		err := ayarYaz(w.kok, w.ayar)
		w.d.Hata = ""
		w.mu.Unlock()
		if err != nil {
			cevap(r, 500, map[string]string{"hata": "Ayar kaydedilemedi."})
			return
		}
		acilistaBaslat(true)
		w.bildir()
		w.durt()
		cevap(r, 200, w.oku())
	})
	m.HandleFunc("POST /baslat", func(r http.ResponseWriter, _ *http.Request) {
		w.mu.Lock()
		w.ayar.Baslat = !w.ayar.Baslat
		b := w.ayar.Baslat
		ayarYaz(w.kok, w.ayar)
		w.mu.Unlock()
		acilistaBaslat(b)
		cevap(r, 200, w.oku())
	})
	return http.HandlerFunc(func(r http.ResponseWriter, q *http.Request) {
		// Başka bir web sitesi bu adresi kullanamasın.
		if h, _, _ := net.SplitHostPort(q.Host); h != "127.0.0.1" && h != "localhost" || q.Method != "GET" && q.Header.Get("X-4K") != "1" {
			http.Error(r, "izin yok", 403)
			return
		}
		r.Header().Set("Cache-Control", "no-store")
		r.Header().Set("X-Content-Type-Options", "nosniff")
		m.ServeHTTP(r, q)
	})
}
func cevap(r http.ResponseWriter, kod int, v any) {
	r.Header().Set("Content-Type", "application/json; charset=utf-8")
	r.WriteHeader(kod)
	json.NewEncoder(r).Encode(v)
}
