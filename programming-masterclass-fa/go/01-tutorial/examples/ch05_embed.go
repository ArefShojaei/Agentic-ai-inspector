// ch05_embed.go — embedding: composition به‌جای inheritance
package main

import "fmt"

type Engine struct {
	Power int
}

func (e Engine) Start() { fmt.Println("  موتور با توان", e.Power, "روشن شد") }

type GPS struct{ Lat, Lon float64 }

func (g GPS) Where() string { return fmt.Sprintf("(%.2f,%.2f)", g.Lat, g.Lon) }

// Car دو struct را embed می‌کند — فیلدها و متدها «promote» می‌شوند
type Car struct {
	Engine
	GPS
	Brand string
}

// متد Car با نام تازه — بدون تداخل با embed ها
func (c Car) Drive() {
	fmt.Println(c.Brand, "در حرکت است", c.Where()) // دسترسی مستقیم به متد GPS
	c.Engine.Start()                               // مسیر صریح همیشه موجود است
}

func main() {
	c := Car{
		Engine: Engine{Power: 180},
		GPS:    GPS{Lat: 35.68, Lon: 51.38},
		Brand:  "سمند",
	}

	// فیلدِ embed شده بدون واسطه دیده می‌شود
	fmt.Println("توان:", c.Power) // == c.Engine.Power
	c.Drive()

	// embedding رابطهٔ has-a است نه is-a: می‌توان Engine را عوض کرد
	c.Engine = Engine{Power: 250}
	fmt.Println("بعد از تعویض موتور، توان:", c.Power)
}
