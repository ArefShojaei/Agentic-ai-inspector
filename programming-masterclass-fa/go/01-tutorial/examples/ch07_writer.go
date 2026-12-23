// ch07_writer.go — پیاده‌سازی io.Writer دلخواه + Reader ترکیبی
package main

import (
	"fmt"
	"io"
	"strings"
)

// CountingWriter: هر بایت نوشته‌شده را می‌شمارد — چون Write داریم، Writer هستیم
type CountingWriter struct {
	N      int
	Prefix string
}

func (cw *CountingWriter) Write(p []byte) (int, error) {
	cw.N += len(p)
	fmt.Printf("%s%s", cw.Prefix, p) // شبیه tee
	return len(p), nil
}

// UpperReader: هرچیزی که Reader باشد را با حروف بزرگ می‌خواند — decorator
type UpperReader struct {
	r *strings.Reader
}

func (u UpperReader) Read(p []byte) (int, error) {
	n, err := u.r.Read(p)
	for i := 0; i < n; i++ {
		if p[i] >= 'a' && p[i] <= 'z' {
			p[i] -= 32 // ASCII uppercase — تبدیل دستی بایت
		}
	}
	return n, err
}

func main() {
	// Writer خودساخته هرجایی که io.Writer بخواهند کار می‌کند — حتی fmt.Fprintf
	cw := &CountingWriter{Prefix: "» "}
	fmt.Fprintf(cw, "سلام %s — %d گوروتین", "Go", 3)
	fmt.Fprintf(cw, "\n")
	fmt.Println("مجموع بایت‌های نوشته‌شده:", cw.N)

	// Reader خودساخته داخل io.Copy — ترکیب‌پذیری واقعی
	src := strings.NewReader("go is fun")
	var dst strings.Builder
	n, _ := io.Copy(&dst, UpperReader{r: src})
	fmt.Println("کپی تبدیل‌شده:", dst.String(), "طول:", n)
}
