package main

// 4K motoru sökülüp takılan ayrı bir parçadır. Sıra, panel ve süre hesabı motoru bilmez;
// yeni motor eklemek için bu arayüzü karşılayan bir tür yazıp motorlar listesine koymak yeter.

import "context"

// Is bir klibin motora verilen hali.
type Is struct {
	Giris  string // İndirilen klip
	Cikti  string // Yazılacak mp4
	Klasor string // Bu işe özel geçici klasör
	Tarz   string // gercekci ya da cizgi
	Bilgi  Bilgi
}

// Bilgi klibin ölçüsü.
type Bilgi struct {
	En, Boy, Kare int
	FPS           string // Kesir olabilir: 24000/1001
	FPSSayi, Sure float64
	Ses           bool
}

type Motor interface {
	Kod() string                                                      // Ayar dosyasındaki kısa ad
	Ad() string                                                       // Panelde görünen ad
	Hazirla(ctx context.Context, soyle func(string)) error            // Eksik dosyaları indirir, kartı bulur
	Isle(ctx context.Context, is Is, ilerle func(oran float64)) error // Klibi 4K yapar
}

func motorlar(a *Araclar) []Motor { return []Motor{&Ucretsiz{a: a}} }

func motorSec(l []Motor, kod string) Motor {
	for _, m := range l {
		if m.Kod() == kod {
			return m
		}
	}
	return l[0]
}

// Uzun kenarı 3840 yapan, çift sayıya yuvarlanmış çıktı ölçüsü.
func hedef(en, boy int) (int, int) {
	u := max(en, boy)
	c := func(x int) int { return (x*3840/u + 1) / 2 * 2 }
	return c(en), c(boy)
}
