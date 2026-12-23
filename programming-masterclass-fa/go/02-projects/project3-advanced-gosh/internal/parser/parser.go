// Package parser — ساخت AST از توکن‌ها
// گرامر:
//
//	line     := stmt ((';'|'&&') stmt)*
//	stmt     := cmd ('|' cmd)*                 → Pipeline
//	cmd      := WORD+ redirect*                → SimpleCmd
//	redirect := ('<'|'>'|'>>') WORD
package parser

import (
	"fmt"

	"gosh/internal/lexer"
)

// Redirect جهت و مقصد تغییر مسیر فایل
type Redirect struct {
	Kind lexer.Kind // RedirIn / RedirOut / RedirAppend
	Path string
}

// SimpleCmd یک فرمان با آرگومان‌ها و redirect هایش
type SimpleCmd struct {
	Words     []lexer.Token // واژه‌های خام — expansion در exec انجام می‌شود
	Redirects []Redirect
}

// Pipeline زنجیرهٔ `cmd1 | cmd2 | ...`
type Pipeline struct {
	Cmds []*SimpleCmd
}

// Statement یک Pipeline + این که به چه شرطی بعدی اجرا شود
type Statement struct {
	Pipe   *Pipeline
	Joiner string // "" | ";" | "&&" — چطور با statement بعدی وصل است
}

// Line نتیجهٔ نهایی parse یک خط
type Line struct {
	Statements []*Statement
}

// Parse توکن‌ها را به AST می‌برد
func Parse(toks []lexer.Token) (*Line, error) {
	p := &parser{toks: toks}
	line := &Line{}
	var cur *Statement

	flush := func() {
		if cur != nil && len(cur.Pipe.Cmds) > 0 {
			line.Statements = append(line.Statements, cur)
		}
		cur = nil
	}

	for {
		t := p.peek()
		switch t.Kind {
		case lexer.EOI:
			flush()
			// «&&» آویزان: a && (بدون فرمان بعدی) — خطا
			if n := len(line.Statements); n > 0 && line.Statements[n-1].Joiner == "&&" {
				return nil, fmt.Errorf("بعد از «&&» فرمانی لازم است")
			}
			return line, nil
		case lexer.Semi:
			p.next()
			flush()
			if cur == nil && len(line.Statements) > 0 {
				line.Statements[len(line.Statements)-1].Joiner = ";"
			}
		case lexer.And:
			p.next()
			flush()
			if len(line.Statements) == 0 {
				return nil, fmt.Errorf("«&&» باید بعد از یک فرمان بیاید")
			}
			line.Statements[len(line.Statements)-1].Joiner = "&&"
		default: // Word یا عملگر redirect → شروع فرمان تازه
			if cur == nil {
				cur = &Statement{Pipe: &Pipeline{}}
			}
			cmd, err := p.parseCmd()
			if err != nil {
				return nil, err
			}
			cur.Pipe.Cmds = append(cur.Pipe.Cmds, cmd)
			if p.peek().Kind == lexer.Pipe {
				p.next()
				if p.peek().Kind == lexer.EOI {
					return nil, fmt.Errorf("بعد از «|» فرمانی لازم است")
				}
			} else {
				flush()
			}
		}
	}
}

type parser struct {
	toks []lexer.Token
	pos  int
}

func (p *parser) peek() lexer.Token { return p.toks[p.pos] }

func (p *parser) next() lexer.Token {
	t := p.toks[p.pos]
	if p.pos < len(p.toks)-1 {
		p.pos++
	}
	return t
}

// parseCmd یک SimpleCmd می‌خواند: واژه‌ها + redirect های پشت سرش
func (p *parser) parseCmd() (*SimpleCmd, error) {
	cmd := &SimpleCmd{}
	for {
		t := p.peek()
		if t.Kind == lexer.Word {
			p.next()
			cmd.Words = append(cmd.Words, t)
			continue
		}
		if t.Kind == lexer.RedirIn || t.Kind == lexer.RedirOut || t.Kind == lexer.RedirAppend {
			p.next()
			arg := p.next() // مسیر فایل
			if arg.Kind != lexer.Word {
				return nil, fmt.Errorf("بعد از %s مسیر فایل لازم است", opName(t.Kind))
			}
			cmd.Redirects = append(cmd.Redirects, Redirect{Kind: t.Kind, Path: arg.Text})
			continue
		}
		break // Pipe/Semi/And/EOI — پایان این فرمان
	}
	if len(cmd.Words) == 0 {
		return nil, fmt.Errorf("فرمان خالی")
	}
	return cmd, nil
}

func opName(k lexer.Kind) string {
	switch k {
	case lexer.RedirIn:
		return "«<»"
	case lexer.RedirOut:
		return "«>»"
	case lexer.RedirAppend:
		return "«>>»"
	}
	return "?"
}
