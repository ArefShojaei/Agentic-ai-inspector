// app.js — رابط کوچک API دفترچه (fetch)
"use strict";

async function api(method, path, body) {
  const res = await fetch(path, {
    method,
    headers: body ? { "Content-Type": "application/json" } : undefined,
    body: body ? JSON.stringify(body) : undefined
  });
  if (!res.ok) throw new Error(`${res.status} ${await res.text()}`);
  return res.json();
}

async function refresh() {
  const data = await api("GET", "/api/notes");
  const list = document.getElementById("list");
  list.innerHTML = "";
  for (const n of data.notes) {
    const div = document.createElement("div");
    div.className = "note";
    const iso = new Date(n.createdAt).toLocaleString("fa-IR");
    div.innerHTML = `<h3>${escapeHtml(n.title)}</h3>
                     <div>${escapeHtml(n.body)}</div>
                     <div class="meta">#${n.id} — ${iso}
                       <button class="del" onclick="del(${n.id})">حذف</button></div>`;
    list.appendChild(div);
  }
}

async function addNote() {
  const title = document.getElementById("title").value.trim();
  const body = document.getElementById("body").value.trim();
  if (!title) return toast("عنوان خالی است!");
  await api("POST", "/api/notes", { title, body });
  document.getElementById("title").value = "";
  document.getElementById("body").value = "";
  toast("افزوده شد ✓");
  refresh();
}

async function del(id) {
  await api("DELETE", `/api/notes/${id}`);
  toast("حذف شد");
  refresh();
}

function toast(msg) {
  const t = document.getElementById("toast");
  t.textContent = msg;
  t.style.display = "block";
  setTimeout(() => (t.style.display = "none"), 1500);
}

function escapeHtml(s) {
  return String(s).replaceAll("&", "&amp;").replaceAll("<", "&lt;")
                  .replaceAll(">", "&gt;").replaceAll('"', "&quot;");
}

refresh();
