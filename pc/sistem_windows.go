package main

import (
	"context"
	_ "embed"
	"os"
	"os/exec"
	"path/filepath"
	"runtime"
	"syscall"
	"time"
	"unsafe"
)

//go:embed simge.ico
var ico []byte

var (
	u32, s32, k32 = syscall.NewLazyDLL("user32.dll"), syscall.NewLazyDLL("shell32.dll"), syscall.NewLazyDLL("kernel32.dll")
	shellAc       = s32.NewProc("ShellExecuteW")
	bildirim      = s32.NewProc("Shell_NotifyIconW")
	uyku          = k32.NewProc("SetThreadExecutionState")
	diskYer       = k32.NewProc("GetDiskFreeSpaceExW")
)

func gizle(c *exec.Cmd) {
	c.SysProcAttr = &syscall.SysProcAttr{HideWindow: true, CreationFlags: 0x08000000 | 0x00004000} // Penceresiz, normalin altı öncelik
}
func u16(s string) uintptr { p, _ := syscall.UTF16PtrFromString(s); return uintptr(unsafe.Pointer(p)) }
func tarayici(u string) {
	if os.Getenv("FD_SESSIZ") == "" {
		a, b := "open", u
		shellAc.Call(0, u16(a), u16(b), 0, 0, 1)
	}
}

// Yalnızca bu kullanıcının açılış listesine yazılır, yönetici izni istemez.
func acilistaBaslat(a bool) {
	const yol = `HKCU\Software\Microsoft\Windows\CurrentVersion\Run`
	arg := []string{"delete", yol, "/v", "FilmDeposu4K", "/f"}
	if y, err := os.Executable(); a && err == nil {
		arg = []string{"add", yol, "/v", "FilmDeposu4K", "/t", "REG_SZ", "/d", `"` + y + `" --sessiz`, "/f"}
	}
	c := exec.Command(filepath.Join(os.Getenv("SystemRoot"), "System32", "reg.exe"), arg...)
	gizle(c)
	c.Run()
}

var uyanik = make(chan bool, 4)

func init() {
	go func() { // Klip sürerken bilgisayar uykuya geçmesin; ekran kapanabilir.
		for acik := false; ; {
			select {
			case acik = <-uyanik:
			case <-time.After(30 * time.Second):
			}
			if acik {
				uyku.Call(1)
			}
		}
	}()
}
func uyanikTut(a bool) { uyanik <- a }

func bosYer(d string) int64 {
	var b uint64
	if r, _, _ := diskYer.Call(u16(d), uintptr(unsafe.Pointer(&b)), 0, 0); r == 0 {
		return 0
	}
	return int64(b)
}

/* ---------- Saatin yanındaki simge ---------- */

type simgeVeri struct {
	boy            uint32
	pencere        uintptr
	kimlik, bayrak uint32
	mesaj          uint32
	ikon           uintptr
	ipucu          [128]uint16
	durum, maske   uint32
	bilgi          [256]uint16
	surum          uint32
	baslik         [64]uint16
	bayrak2        uint32
	guid           [16]byte
	balon          uintptr
}
type pencereSinif struct {
	boy, bicim                          uint32
	islev                               uintptr
	ek1, ek2                            int32
	ornek, ikon, imlec, zemin, menu, ad uintptr
	kucuk                               uintptr
}
type pencereMesaj struct {
	pencere uintptr
	mesaj   uint32
	w, l    uintptr
	an      uint32
	x, y    int32
	ek      uint32
}

const simgeMesaji, kapatMesaji = 0x8001, 0x8002

func simge(ctx context.Context, dur func(), ac func(), yazi func() string) {
	runtime.LockOSThread()
	al := func(ad string, a ...uintptr) uintptr { r, _, _ := u32.NewProc(ad).Call(a...); return r }
	y := filepath.Join(os.TempDir(), "filmdeposu4k.ico")
	os.WriteFile(y, ico, 0o644)
	v := simgeVeri{kimlik: 1, bayrak: 1 | 2 | 4, mesaj: simgeMesaji}
	v.boy = uint32(unsafe.Sizeof(v))
	v.ikon = al("LoadImageW", 0, u16(y), 1, 0, 0, 0x10|0x40)
	ipucu := func() { s, _ := syscall.UTF16FromString(yazi()); v.ipucu = [128]uint16{}; copy(v.ipucu[:127], s) }
	tekrar := uint32(al("RegisterWindowMessageW", u16("TaskbarCreated")))
	var pen uintptr
	islev := syscall.NewCallback(func(h uintptr, m uint32, w, l uintptr) uintptr {
		switch {
		case m == simgeMesaji && uint32(l) == 0x0202: // Sol tık
			ac()
		case m == simgeMesaji && uint32(l) == 0x0205: // Sağ tık
			menu := al("CreatePopupMenu")
			al("AppendMenuW", menu, 0, 1, u16("Aç"))
			al("AppendMenuW", menu, 0, 2, u16("Kapat"))
			var n struct{ x, y int32 }
			al("GetCursorPos", uintptr(unsafe.Pointer(&n)))
			al("SetForegroundWindow", h)
			s := al("TrackPopupMenu", menu, 0x100, uintptr(n.x), uintptr(n.y), 0, h, 0)
			al("DestroyMenu", menu)
			if s == 1 {
				ac()
			} else if s == 2 {
				dur()
				al("PostQuitMessage", 0)
			}
		case m == kapatMesaji:
			al("PostQuitMessage", 0)
		case m == 0x0113: // Zamanlayıcı
			ipucu()
			bildirim.Call(1, uintptr(unsafe.Pointer(&v)))
		case m == tekrar && tekrar != 0: // Görev çubuğu yeniden açıldı
			bildirim.Call(0, uintptr(unsafe.Pointer(&v)))
		default:
			return al("DefWindowProcW", h, uintptr(m), w, l)
		}
		return 0
	})
	o, _, _ := k32.NewProc("GetModuleHandleW").Call(0)
	ad, _ := syscall.UTF16PtrFromString("FilmDeposu4K")
	c := pencereSinif{islev: islev, ornek: o, ad: uintptr(unsafe.Pointer(ad))}
	c.boy = uint32(unsafe.Sizeof(c))
	al("RegisterClassExW", uintptr(unsafe.Pointer(&c)))
	pen = al("CreateWindowExW", 0, uintptr(unsafe.Pointer(ad)), uintptr(unsafe.Pointer(ad)), 0, 0, 0, 0, 0, 0, 0, o, 0)
	if pen == 0 { // Simge olmadan da çalışır
		<-ctx.Done()
		return
	}
	v.pencere = pen
	ipucu()
	bildirim.Call(0, uintptr(unsafe.Pointer(&v)))
	al("SetTimer", pen, 1, 3000, 0)
	go func() { <-ctx.Done(); al("PostMessageW", pen, kapatMesaji, 0, 0) }()
	var m pencereMesaj
	for int32(al("GetMessageW", uintptr(unsafe.Pointer(&m)), 0, 0, 0)) > 0 {
		al("TranslateMessage", uintptr(unsafe.Pointer(&m)))
		al("DispatchMessageW", uintptr(unsafe.Pointer(&m)))
	}
	bildirim.Call(2, uintptr(unsafe.Pointer(&v)))
	runtime.KeepAlive(ad)
}
