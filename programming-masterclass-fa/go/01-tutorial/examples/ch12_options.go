// ch12_options.go — الگوی functional options برای سازنده با پارامتر اختیاری
package main

import "fmt"

type Server struct {
	host    string
	port    int
	tls     bool
	timeout int // ثانیه
}

type Option func(*Server) // خودِ تنظیم‌کننده

func WithPort(p int) Option    { return func(s *Server) { s.port = p } }
func WithHost(h string) Option { return func(s *Server) { s.host = h } }
func WithTLS() Option          { return func(s *Server) { s.tls = true } }
func WithTimeout(sec int) Option {
	return func(s *Server) { s.timeout = sec }
}

// سازندهٔ پیش‌فرض + هر تعداد option — جای ۲^۴ overload
func NewServer(opts ...Option) *Server {
	s := &Server{host: "localhost", port: 8080, timeout: 30} // پیش‌فرض‌ها
	for _, opt := range opts {
		opt(s)
	}
	return s
}

func (s Server) Endpoint() string {
	scheme := "http"
	if s.tls {
		scheme = "https"
	}
	return fmt.Sprintf("%s://%s:%d (timeout %ds)", scheme, s.host, s.port, s.timeout)
}

func main() {
	s1 := NewServer() // همه پیش‌فرض
	s2 := NewServer(WithPort(9090), WithTLS(), WithTimeout(5))
	s3 := NewServer(WithHost("api.example.com"), WithPort(443))
	fmt.Println(s1.Endpoint())
	fmt.Println(s2.Endpoint())
	fmt.Println(s3.Endpoint())
}
