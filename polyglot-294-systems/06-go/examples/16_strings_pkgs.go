// درس ۱۶: رشته‌ها، فرمت‌بندی و بسته‌های پرکاربرد stdlib
// اجرا: go run examples/16_strings_pkgs.go
//
// Go از stdlib غنی‌ای برخوردار است؛ این درس چند بسته پرکاربرد را معرفی می‌کند:
// strings (کار با رشته) · strconv (تبدیل) · time (زمان) · encoding/json (JSON).

package main

import (
	"encoding/json"
	"fmt"
	"strconv"
	"strings"
	"time"
)

func main() {
	// strings: جستجو/برش/جایگزینی — رشته‌ها در Go UTF-8 و immutable هستند
	title := "  آموزش Go از صفر تا minifw  "
	fmt.Printf("trim: %q\n", strings.TrimSpace(title))
	fmt.Println("شامل «Go»؟", strings.Contains(title, "Go"))
	fmt.Println("بالا:", strings.ToUpper("slug"))
	fmt.Println("split:", strings.Split("a,b,c", ","))
	fmt.Println("join:", strings.Join([]string{"حلقه", "تو در تو"}, " + "))
	fmt.Println("replace:", strings.ReplaceAll("a-b-c", "-", "_"))
	fmt.Printf("repeat: %q\n", strings.Repeat("=", 10))

	// strings.Builder — برای ساخت رشته در حلقه (بدون هزینه کپی)
	var b strings.Builder
	for _, w := range []string{"Routing", "Middleware", "Repository"} {
		b.WriteString(w)
		b.WriteString("، ")
	}
	fmt.Println("builder:", b.String())

	// strconv: تبدیل نوع پرکاربرد در web (query params رشته‌اند!)
	n, _ := strconv.Atoi("42")
	f, _ := strconv.ParseFloat("3.14", 64)
	fmt.Println("Atoi:", n+1, "| ParseFloat:", f*2)
	fmt.Println("FormatInt:", strconv.Itoa(255))

	// time: زمان‌بندی و قالب‌بندی (قالب مرجع Go: 2006-01-02 15:04:05)
	now := time.Now()
	fmt.Println("الان:", now.Format("2006-01-02 15:04:05"))
	fmt.Println("یونیکس:", now.Unix())
	dur := 2*time.Second + 500*time.Millisecond
	fmt.Println("مدت:", dur, "=", dur.Milliseconds(), "ms")

	// time.Add برای timestamps مدل‌ها (createdAt / updatedAt / deletedAt)
	created := now.Add(-24 * time.Hour)
	fmt.Println("دیروز:", created.Format("2006-01-02"))

	// encoding/json: قلب ساخت API — Marshal/Unmarshal
	article := map[string]any{
		"id": 1, "title": "معرفی minifw", "published": true,
	}
	raw, _ := json.Marshal(article)
	fmt.Println("JSON:", string(raw))

	var out map[string]any
	json.Unmarshal(raw, &out)
	fmt.Println("برگشتن از JSON — عنوان:", out["title"])

	// Marshal با تورفتگی خوانا
	pretty, _ := json.MarshalIndent(article, "", "  ")
	fmt.Println("JSON خوانا:", string(pretty))
}
