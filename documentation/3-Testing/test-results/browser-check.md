# Browser and responsive check

Run on 2026-12-11 22:16 by `tools/browser-check.mjs` against http://localhost/HomeFix.

**All checks passed.**

Not run: Microsoft Edge: could not be started headless on this machine (read ECONNRESET). See the Testing Document for the manual check.

## Layout: no sideways scrolling, no console or CSP errors

| Browser | Version | Role | Width | Pages | Pages with overflow | Console errors | Status |
|---|---|---|---|---|---|---|---|
| Google Chrome | Chrome/158.0.8127.108 | guest | Desktop 1366 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | guest | Tablet 768 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | guest | Phone 375 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Desktop 1366 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Tablet 768 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | customer | Phone 375 px | 6 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Desktop 1366 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Tablet 768 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | technician | Phone 375 px | 5 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Desktop 1366 px | 7 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Tablet 768 px | 7 | 0 | 0 | Pass |
| Google Chrome | Chrome/158.0.8127.108 | admin | Phone 375 px | 7 | 0 | 0 | Pass |

## Front-end behaviour

| Behaviour | Google Chrome |
|---|---|
| Landing search hides cards that do not match | Pass |
| Phone menu button opens the landing navigation | Pass |
| Password show/hide button switches the field type | Pass |
| Request history search filters the list | Pass |
| Notification bell opens its dropdown | Pass |
| Menu dropdown opens from the dynamic navigation | Pass |
| Negotiate button opens the offer panel | Pass |
| Admin reason panel opens from the row button | Pass |
