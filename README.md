# SAW.com Domain Acquisition for WHMCS

Turn “domain taken” searches into revenue. When a customer searches for a domain that is already registered, the module offers them help acquiring it through SAW.com, a professional domain brokerage.

A short pop-up on your site explains the service. Interested customers continue to a secure SAW.com page to submit their request (domain, budget and message) and pay a small brokerage fee. SAW.com brokers then contact the current owner and negotiate on the buyer’s behalf.

## Features

- Acquisition offer shown when a searched domain is unavailable
- Lightweight intro pop-up embedded in your WHMCS site
- Translated into 23 languages, shown in the visitor’s WHMCS language
- Request form and payment handled on SAW.com: no buyer data or payments processed on your side
- No extra work for your support team: SAW.com handles all negotiation and transfer
- Free to install, easy setup with your SAW.com Affiliate ID

## Requirements

- WHMCS 9.1, 9.0 (tested on 9.0.8) or 8.13.
- The Standard Cart order form, the WHMCS default. The domain search page of the newer Nexus Cart isn’t supported yet.
- PHP 7.4, 8.1, 8.2, 8.3 or 8.4, whichever your WHMCS version supports, with the `mbstring` extension. The full flow is tested on PHP 8.2, unit tests run on PHP 7.4 and 8.1 to 8.4.
- `intl` extension recommended, for internationalized domain names
- A free SAW.com affiliate account: [sign up](https://buy.saw.com/affiliates)

## Installation

1. Download `sawbroker-X.Y.Z.zip` from the [latest release](https://github.com/Saw-com/whmcs-plugin/releases/latest).
2. Unzip it and upload the `modules/addons/sawbroker` folder into `<whmcs_root>/modules/addons/`. You should end up with `<whmcs_root>/modules/addons/sawbroker/sawbroker.php`. The `README.md`, `LICENSE` and `CHANGELOG.md` files at the top of the zip don’t need uploading.
3. In WHMCS admin, open **Configuration > System Settings > Addon Modules**.
4. Find **SAW.com Domain Acquisition** and click **Activate**.
5. Click **Configure**, enter your Affiliate ID, and under **Access Control** tick the admin roles that may open the module page. Save.

### Verify the download

Optional. Each release comes with a `sawbroker-X.Y.Z.zip.sha256` file. It checks that your zip is complete and matches the one published with the release.

```sh
sha256sum -c sawbroker-X.Y.Z.zip.sha256
```

Keep the `.sha256` file next to the zip. On macOS use `shasum -a 256 -c` instead of `sha256sum -c`.

## Configuration

| Setting                      | Description                                                                                                                              |
| ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Affiliate ID                 | Required. Credits the customers you send to your account. Find it after [logging in](https://buy.saw.com/affiliates/login) to SAW.com.   |
| Broker Site URL              | Where customers continue to. Must be an `https://` address. Keep the default `https://buy.saw.com` unless SAW.com asks you to change it. |
| Offer On Domain Search       | Shows the offer next to unavailable domain results. On by default.                                                                       |
| Unavailable Result Selectors | Comma separated CSS selectors that match unavailable domain results in your theme. The defaults cover the standard WHMCS themes.         |

Nothing is shown to customers until an Affiliate ID is set. A Broker Site URL that isn’t a valid `https://` address also keeps the module hidden. The module page under **Addons > SAW.com Domain Acquisition** shows what is missing and links to a preview of the intro page.

### Custom themes

WHMCS has no hook for domain availability results, so the offer is attached in the browser. If your theme renders unavailable results with different markup, set **Unavailable Result Selectors** to match it.

## Upgrading

1. Download the new zip from the [latest release](https://github.com/Saw-com/whmcs-plugin/releases/latest).
2. Delete `<whmcs_root>/modules/addons/sawbroker`, then upload the new `modules/addons/sawbroker` folder in its place. Deleting first makes sure files removed in the new version don’t stay behind.
3. Check the [changelog](CHANGELOG.md) for anything new to configure.

Your settings are kept. They live in the WHMCS database, not in the module folder.

## Uninstalling

1. In WHMCS admin, open **Configuration > System Settings > Addon Modules**, find **SAW.com Domain Acquisition** and click **Deactivate**.
2. Delete `<whmcs_root>/modules/addons/sawbroker`.

The module creates no database tables of its own.

## How it works

- `hooks.php` adds the stylesheet, settings and script to client area pages once the module is configured. It also adds a **Request a Broker** item to the client area menu, which opens the intro page as a full page.
- `assets/sawbroker.js` finds unavailable domain results and adds an offer that opens the intro page in a pop-up (`index.php?m=sawbroker&domain=<domain>`).
- **Hire a broker** opens `https://buy.saw.com/acquire?registrarId=<Affiliate ID>&domain=<domain>`, where the customer submits the request and pays the fee. The module stores no customer data.

## Development

```sh
composer install
composer test
```

Styles are Tailwind v4, compiled into `modules/addons/sawbroker/assets/sawbroker.css`. Sources and a standalone preview are in `build/`:

```sh
cd build && npm install && npm run dev
```

Open http://localhost:8090/?domain=example.com. Run `npm run css` and commit the compiled CSS after changing classes.

### Releasing

1. Bump `version` in `modules/addons/sawbroker/sawbroker.php`.
2. In `CHANGELOG.md`, move the `[Unreleased]` items into a dated `## [X.Y.Z] - YYYY-MM-DD` entry and update the compare links at the bottom.
3. Merge to `main`, then tag that commit: `git tag vX.Y.Z && git push origin vX.Y.Z`.
4. The release workflow checks the tag is on `main` and matches the version and changelog, runs CI, and builds `sawbroker-X.Y.Z.zip` with a SHA-256 file. It then opens a draft GitHub Release with notes from the changelog.
5. Review the draft on GitHub and publish it.

## Support

- Account, affiliate or broker questions: support@saw.com
- Bugs in the module: [open an issue](https://github.com/Saw-com/whmcs-plugin/issues)

## License

[MIT](LICENSE)

The SAW.com name and logo are trademarks of Saw.com. The MIT License doesn’t give any right to use them, for example to name or brand a modified version. The Trustpilot logo belongs to Trustpilot.
