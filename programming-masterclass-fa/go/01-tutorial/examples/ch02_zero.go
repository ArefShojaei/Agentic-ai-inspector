// ch02_zero.go — zero value ها: متغیر بدون مقدار، هرگز garbage نیست
package main

import "fmt"

// متغیرهای package-level با var — اینجا := مجاز نیست
var (
	count    int
	pi       float64
	name     string
	ready    bool
	pointer  *int
	list     []int
	lookup   map[string]int
	anything any // alias برای interface{}
)

func main() {
	fmt.Println("int      →", count)    // 0
	fmt.Println("float64  →", pi)       // 0
	fmt.Println("string   →", name)     // "" خالی
	fmt.Println("bool     →", ready)    // false
	fmt.Println("pointer  →", pointer)  // <nil>
	fmt.Println("slice    →", list)     // [] — nil slice هم len=0 است
	fmt.Println("map      →", lookup)   // map[]
	fmt.Println("any      →", anything) // <nil>

	// nil slice و خواندن nil map مجازند — فقط نوشتن روی nil map panic است
	fmt.Println("len(nil slice):", len(list), " خواندن nil map:", lookup["x"])
}
