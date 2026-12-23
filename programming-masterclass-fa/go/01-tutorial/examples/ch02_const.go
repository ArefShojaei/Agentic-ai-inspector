// ch02_const.go — const و iota: enum ها و bit flag ها
package main

import "fmt"

// iota در هر «خط» const یکی اضافه می‌شود
type Level int

const (
	Debug Level = iota // 0
	Info               // 1
	Warn               // 2
	Error              // 3
)

func (l Level) String() string { // متد برای چاپ خوشگل — فصل ۶
	names := [...]string{"DEBUG", "INFO", "WARN", "ERROR"}
	if int(l) < len(names) {
		return names[l]
	}
	return "UNKNOWN"
}

// الگوی bit flag با shift
const (
	FlagRead  = 1 << iota // 0001
	FlagWrite             // 0010
	FlagExec              // 0100
)

func main() {
	fmt.Println(Info, Warn, Error) // INFO WARN ERROR

	perm := FlagRead | FlagWrite // 0011 = 3
	fmt.Printf("permissions: %b (read=%v write=%v exec=%v)\n",
		perm, perm&FlagRead != 0, perm&FlagWrite != 0, perm&FlagExec != 0)

	// iota با expression: درک قوی‌تر
	for i := 0; i < 5; i++ {
		fmt.Printf("2^%d = %d\n", i, 1<<i)
	}
}
