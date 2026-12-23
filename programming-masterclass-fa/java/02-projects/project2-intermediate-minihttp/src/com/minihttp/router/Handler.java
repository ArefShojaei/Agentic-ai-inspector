package com.minihttp.router;

import com.minihttp.http.HttpRequest;

/** handler ساده: درخواست را می‌گیرد، پاسخ را پر می‌کند */
@FunctionalInterface
public interface Handler {
    void handle(HttpRequest req, com.minihttp.http.HttpResponse res) throws Exception;
}
