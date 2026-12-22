#!/usr/bin/env python3
"""Check over HTTP that a private login address cannot be bypassed or discovered.

Usage: python3 tests/login_routes.py http://localhost:8080 my-login
"""

import http.client
import sys
from urllib.parse import urlencode, urlsplit

FORM = 'id="loginform"'
BAD_LOGIN = {"log": "adminlume-no-such-user", "pwd": "not-a-password"}


def main() -> int:
    if len(sys.argv) != 3:
        print(__doc__)
        return 2
    base, slug = urlsplit(sys.argv[1]), sys.argv[2].strip("/")
    if base.hostname not in ("localhost", "127.0.0.1"):
        print("Local sites only.")
        return 2
    root = base.path.rstrip("/")
    failures = 0
    is_login = []

    def send(path, body=None, referer=None):
        # http.client sends the path untouched, so //wp-login.php is not normalized.
        connection = http.client.HTTPConnection(base.hostname, base.port or 80, timeout=60)
        headers = {"Content-Type": "application/x-www-form-urlencoded"} if body else {}
        if referer:
            headers["Referer"] = referer
        connection.request("POST" if body else "GET", path, urlencode(body) if body else None, headers)
        response = connection.getresponse()
        text = response.read().decode("utf-8", "replace")
        connection.close()
        is_login.append(response.getheader("X-Test-Is-Login"))
        return response.status, response.getheader("Location") or "", response.getheader("Set-Cookie") or "", text

    def check(ok, label, detail=""):
        nonlocal failures
        failures += not ok
        print(("ok   " if ok else "FAIL ") + label + ("" if ok else f" ({detail})"))

    status, _, _, text = send(f"{root}/{slug}/")
    if status == 404:
        # Sites without pretty permalinks use /?slug.
        status, _, _, text = send(f"{root}/?{slug}")
    check(status == 200 and FORM in text, "the private address shows the login screen", status)
    if is_login[-1] is not None:
        # Sent by the must-use plugin that run-wordpress.sh installs.
        check(is_login[-1] == "1", "is_login() is true at the private address", is_login[-1])

    login = f"{root}/wp-login.php"
    postpass = f"{login}?action=postpass"
    blocked = [
        (login, None),
        (f"{login}/", None),
        (f"{login}/x", None),
        (f"{login}/x.php", None),
        (f"{login}/wp-admin/admin-ajax.php", None),
        (f"/{login}", None),
        (f"{root}/./wp-login.php", None),
        (f"{root}/wp-admin/../wp-login.php", None),
        (f"{root}/%77p-login.php", None),
        (f"{login}?action=register", None),
        (f"{root}/wp-signup.php", None),
        (f"{root}/wp-signup.php/x", None),
        (postpass, None),
        (login, BAD_LOGIN),
        (postpass, BAD_LOGIN),
        (postpass, {"action": "login", **BAD_LOGIN}),
        (postpass, {"action": "login", "post_password": "x", **BAD_LOGIN}),
        (postpass, {"action[]": "x", "post_password": "x", **BAD_LOGIN}),
        (f"{postpass}&key=x", {"post_password": "x"}),
        (f"{postpass}&checkemail=x", {"post_password": "x"}),
    ]
    for path, body in blocked:
        status, location, _, text = send(path, body)
        label = f"{'POST' if body else 'GET'} {path}" + (f" [{', '.join(body)}]" if body else "")
        check(status == 404 and FORM not in text and slug not in text + location, f"{label} is a 404 without the address", f"{status} {location}")

    for target in (f"{root}/", f"{root}/wp-login.php"):
        # Older WordPress versions return to the referring page instead of redirect_to.
        referer = f"{base.scheme}://{base.netloc}{target}"
        status, location, cookie, text = send(postpass, {"post_password": "x", "redirect_to": target}, referer)
        check(status == 302 and "wp-postpass_" in cookie and slug not in location + text, f"a post password is accepted and returns to {target}", f"{status} {location}")

    print(f"{failures} failed" if failures else "All checks passed")
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
