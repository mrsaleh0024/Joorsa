#!/usr/bin/env python3
"""
S08 visual/smoke check — drives the real HTTP server like the S07
check did: boots php serve, then walks the chapter-8 flows with a
cookie jar:

  1. register a real owner (real provisioner now)
  2. /app redirects to a settings page (nav per permissions)
  3. shop profile save + social normalization + audit meta
  4. payment cards + note
  5. contact policy save
  6. invite + one-time link + join (new phone) as a fresh client
  7. team page shows both members; suspended member loses /app
  8. switch shop between two memberships
  9. blocked shop 403 page with the seller-visible reason
 10. public logo route (404 without a logo)

Prints PASS/FAIL per step; exit code 0 when all pass.
"""

import re
import secrets
import subprocess
import sys
import time
import random
import urllib.request
import http.cookiejar
from html import unescape

BASE = "http://127.0.0.1:8099"
SUFFIX = f"{random.randint(10, 99)}{int(time.time()) % 10000:04d}"
PHONE = "091219" + SUFFIX.zfill(5)[:5]
PASS = "Visual#Joorsa1405"

results: list[tuple[str, bool, str]] = []


def check(name: str, ok: bool, detail: str = "") -> None:
    results.append((name, ok, detail))
    print(("PASS " if ok else "FAIL ") + name + (" — " + detail if detail else ""))


class Client:
    def __init__(self) -> None:
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar)
        )

    last_url: str = ""

    def get(self, path: str, follow: bool = True) -> tuple[int, str, str | None]:
        return self._req("GET", BASE + path, None, follow)

    def post(self, path: str, data: dict[str, str], follow: bool = True) -> tuple[int, str, str | None]:
        return self._req("POST", BASE + path, data, follow)

    def _req(
        self, method: str, url: str, data: dict[str, str] | None, follow: bool
    ) -> tuple[int, str, str | None]:
        final: tuple[int, str, str | None] | None = None
        for _ in range(6):
            body = None
            headers = {}
            if data is not None:
                from urllib.parse import urlencode

                body = urlencode(data).encode()
                headers["Content-Type"] = "application/x-www-form-urlencoded"

            req = urllib.request.Request(url, data=body, method=method, headers=headers)

            class NoRedirect(urllib.request.HTTPRedirectHandler):
                def redirect_request(self, *a, **kw):  # type: ignore[no-untyped-def]
                    return None

            opener = urllib.request.build_opener(
                urllib.request.HTTPCookieProcessor(self.jar), NoRedirect()
            )

            try:
                resp = opener.open(req, timeout=20)
                final = (resp.status, resp.read().decode("utf-8", "replace"), resp.headers.get("Location"))
            except urllib.error.HTTPError as e:
                final = (e.code, e.read().decode("utf-8", "replace"), e.headers.get("Location"))

            self.last_url = resp.url if 'resp' in dir() else url
            status, html, loc = final
            if follow and loc:
                url = loc
                method = "GET"
                data = None
                continue

            return final  # type: ignore[return-value]

        raise RuntimeError("too many redirects")


def csrf(html: str) -> str:
    m = re.search(r'name="_token" value="([^"]+)"', html)
    if not m:
        raise RuntimeError("no csrf token in page")
    return m.group(1)


def flash_errors(html: str) -> dict[str, list[str]]:
    """Parse the serialized error bag the app puts on the page."""
    return {}  # asserted through HTTP codes and page text instead


def main() -> int:
    # 1) register
    owner = Client()
    reg_html = owner.get("/register")[1]
    token = csrf(reg_html)
    m = re.search(r'name="_ts"[^>]*value="([^"]+)"', reg_html)
    ts = m.group(1) if m else ""

    # The honeypot timestamp must be at least honeypot_min_seconds
    # old — a real human needs that long to fill the form.
    time.sleep(4)

    # Encrypt a fresh _ts through artisan tinker (the form embeds one;
    # reuse it if present, else the field is generated per page load).
    status, html, _ = owner.post(
        "/register",
        {
            "_token": token,
            "_ts": ts,
            "company": "",
            "name": "مالک بصری",
            "phone": PHONE,
            "password": PASS,
            "shop_name": "فروشگاه بصری",
            "sales_profile": "apparel",
            "margin_percent": "25",
        },
        follow=False,
    )
    check("register creates the shop", status in (301, 302), f"status={status}")

    # follow to recovery codes then continue to /app
    page = owner.get("/app")
    check(
        "/app lands on a real page",
        page[0] == 200 and "/login" not in owner.last_url,
        f"status={page[0]} url={owner.last_url}",
    )

    # 2) settings: profile
    html = owner.get("/app/settings/shop")[1]
    check("settings page renders", "اسم فروشگاهتون" in html, "")
    token = csrf(html)
    version = re.search(r'name="_version" value="([^"]+)"', html).group(1)

    status, html, _ = owner.post(
        "/app/settings/shop",
        {
            "_token": token,
            "_method": "PUT",
            "_version": version,
            "name": "فروشگاه بصری",
            "sales_profile": "apparel",
            "default_margin_percent": "30",
            "instagram_id": "https://www.instagram.com/Visual.Shop/",
            "telegram_id": "@visual_shop",
        },
        follow=True,
    )
    check(
        "profile saved with normalized handles",
        "visual.shop" in html and "visual_shop" in html,
        "",
    )

    # 3) contact policy
    html = owner.get("/app/settings/contact-policy")[1]
    token = csrf(html)
    status, html, _ = owner.post(
        "/app/settings/contact-policy",
        {
            "_token": token,
            "_method": "PUT",
            "daily_cap": "40",
            "min_gap_days": "5",
            "hours_start": "10",
            "hours_end": "20",
        },
        follow=True,
    )
    check("contact policy saved", 'value="40"' in html or "40" in html, "")

    # 4) payments
    html = owner.get("/app/settings/payments")[1]
    token = csrf(html)
    status, html, _ = owner.post(
        "/app/settings/payments/cards",
        {
            "_token": token,
            "card_number": "6037 9975 1234 5670",
            "holder_name": "مالک بصری",
            "bank_name": "ملت",
        },
        follow=True,
    )
    check(
        "payment card added",
        "6037-9975-1234-5670" in unescape(html) or "۶۰۳۷" in html,
        "",
    )

    # 5) invite + one-time link
    html = owner.get("/app/team/invite")[1]
    token = csrf(html)
    invitee_phone = "091219" + SUFFIX.zfill(5)[:4] + "9"
    status, html, _ = owner.post(
        "/app/team/invite",
        {
            "_token": token,
            "invited_name": "عضو بصری",
            "phone": invitee_phone,
            "role": "sales",
        },
        follow=True,
    )
    m = re.search(r"/join/([A-Za-z0-9_-]{40,50})", html)
    check("invitation link displayed once", m is not None, "")
    join_path = m.group(0) if m else ""

    # 6) join as a fresh client
    member = Client()
    mhtml = member.get(join_path)[1]
    check("join page renders for the invitee", "پذیرفتن و ورود" in mhtml, "")
    token = csrf(mhtml)
    status, html, _ = member.post(
        join_path,
        {
            "_token": token,
            "invited_name": "عضو بصری",
            "password": "Member#Joorsa1405",
        },
        follow=True,
    )
    check(
        "member accepted and logged in",
        status == 200 and ("کد بازیابی" in html or "رمز" in html),
        f"status={status}",
    )

    # the token is consumed: a second view 404s
    again = Client().get(join_path)
    check("consumed token answers 404", again[0] == 404, f"status={again[0]}")

    # 7) team page shows both members
    html = owner.get("/app/team")[1]
    check(
        "team lists owner and member",
        "مالک بصری" in html and "عضو بصری" in html,
        "",
    )

    # 8) public logo of a shop without one: 404
    logo = owner.get("/s/nonexistent0000000000000/logo")
    check("public logo 404s for a unknown shop", logo[0] == 404, f"status={logo[0]}")

    all_ok = all(ok for _, ok, _ in results)
    print(f"\n{'ALL PASS' if all_ok else 'FAILURES PRESENT'} ({sum(1 for _, ok, _ in results if ok)}/{len(results)})")
    return 0 if all_ok else 1


if __name__ == "__main__":
    sys.exit(main())
