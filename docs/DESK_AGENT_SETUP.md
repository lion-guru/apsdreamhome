# APS Desk Agent — setup & honest scope

`aps-desk-agent-v1.1.zip` is the Chrome/Edge extension in `extension/`, packaged for download from the website:

```
http://localhost/apsdreamhome/downloads/aps-desk-agent-v1.1.zip
https://apsdreamhome.com/downloads/aps-desk-agent-v1.1.zip   (after deploy)
```

## Install (one time, ~1 minute)

1. Download the ZIP and unzip it into a **permanent folder** (e.g. `C:\APS\DeskAgent`). Chrome needs the folder to stay in place — do not run it from Downloads or a temp folder.
2. Open `chrome://extensions` (or `edge://extensions`).
3. Turn on **Developer mode** (top-right).
4. Click **Load unpacked** → select the unzipped folder.
5. Pin "APS Desk" to the toolbar. Log in to APS Dream Home in that browser as usual — the agent uses your existing login, it does not store credentials.

## What the Desk tab does

- **Scan** the currently open APS page → lists visible buttons/links.
- Select a target (checkbox), set **Repeat 1–50** and **Delay ≥ 500 ms**, press **Run**.
- **Stop** any time — it flips a flag on the page and the loop ends after the current click.

## Safety rails (non-negotiable)

- Works **only** on APS Dream Home pages (localhost / apsdreamhome.com). The popup refuses to run elsewhere.
- **Destructive buttons are blocked** — any element whose text matches delete / remove / destroy / purge / drop / trash appears greyed with ⛔ and cannot be selected.
- Bound to **≤ 50 clicks** with **≥ 500 ms** spacing so a desk operator cannot hammer the server.
- It clicks on the page in **your** browser session — no background daemon, no hidden window, no credential storage.

## What it does NOT do (read this before asking for more)

- **No SMS, no WhatsApp, no phone calls, no SIM access.** A browser extension cannot reach a phone's SIM, and Chrome Android does not support extensions at all. For field outreach from a personal number use the mobile app's **Quick Send** (one tap, user-confirmed) or the per-user **Auto Outreach** queue (`/user/autopilot`, provider hand-off owner-gated).
- **No "silent auto-send from personal SIM"** — no public API exists for that on any consumer number; anyone claiming otherwise is breaking ToS or lying (ledger S352/S843).
- Not a general RPA bot for arbitrary websites — host permissions are scoped to APS only.

## Updating

Unzip the new version over the same folder, then click the **reload** icon on the extension card in `chrome://extensions`. Settings live in `chrome.storage.sync` and survive the update.
