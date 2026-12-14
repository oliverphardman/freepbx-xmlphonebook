# XML Phonebook for FreePBX 17

> [!WARNING]
> IP spoofing is a thing. This module is designed for use with crappy SIP phones that don't support LDAPS, mTLS or
> something more secure. Use at your own risk!

Serves Contact Manager groups to desk phones as XML phone books for several phone brands.
Each rule in **Applications > XML Phonebook** lets an IP address or network read selected groups. Unlisted addresses
get `403 Forbidden`. A client matching several rules sees the groups of all of them. Private groups are never served.

![XML Phonebook admin page listing access rules, cache setting and phones seen](docs/image.png)

For open access, add a rule for `0.0.0.0/0` (IPv4) or `::/0` (IPv6). Anyone who can reach the web server can then
download that rule's groups.

## Formats

URLs are `<server>:<port>/xmlphonebook/<file>`. Only the Grandstream download has been tested with a phone.

| File | Format | Notes |
|---|---|---|
| `phonebook_grandstream.xml` or `phonebook.xml` | Grandstream, including the Avaya E129 | Vendor documented |
| `phonebook_yealink.xml` | Yealink | Vendor documented |
| `phonebook_snom.xml` | Snom | Vendor documented, marked deprecated by Snom |
| `phonebook_cisco.xml` | Cisco IP Phone services | 32 entries a page with soft keys; paging unverified |
| `phonebook_polycom.xml` | Poly / Polycom | Layout from older guides and community examples |
| `phonebook_zoiper.xml` | Zoiper 5 PRO XML contact service | Vendor documented, includes photos |

Only the Zoiper format links to contact photos. They are served as `<server>:<port>/xmlphonebook/photo_<id>.png`, under
the same access rules as the phone book.

Polycom phones fetch fixed names from a provisioning server, so `000000000000-directory.xml` and
`<MAC>-directory.xml` also return the Polycom format.

## Options

- **Contact order**: **Display name (A-Z)** by default, or **Original**, the order contacts were added to Contact
  Manager. Some phones sort the list themselves.
- **Cache** (off by default): keeps the generated XML for up to 1440 minutes. Access rules are still checked on every
  request. Contact changes wait for the cache to expire; saving the setting clears it.

## Install

Back up FreePBX first. Then, as root on the PBX, install the latest release:

```bash
fwconsole ma downloadinstall https://github.com/oliverphardman/freepbx-xmlphonebook/releases/latest/download/xmlphonebook.tar.gz
fwconsole reload
```

The module is unsigned, so FreePBX will warn about it. It publishes `/xmlphonebook/phonebook.xml` through a link in
the web root.

## Phone settings

For a phone at `10.20.0.50` and a PBX at `10.20.0.10`, add a rule for `10.20.0.50` and set the phone as follows:

| Setting | Value |
|---|---|
| Phonebook XML download | HTTP or HTTPS, matching the web server |
| Server path | `10.20.0.10:<port>/xmlphonebook` |
| Download interval | 5 to 720 minutes |

Access is decided by the address the web server sees, so do not put a reverse proxy or NAT between phone and server.
An IP rule is not authentication: use it only on a trusted network.

## HTTP for phones without modern TLS

Some older phones only speak TLS 1.0, which current web servers refuse. Rather than weakening TLS, serve the phone
book over HTTP. Names and numbers then cross the network unencrypted, so do this only on a trusted LAN.

If FreePBX already answers HTTP on your network, point the phone at that. Otherwise, add an Apache site that serves
only the phone book. Create `/etc/apache2/sites-available/xmlphonebook-http.conf`, replacing the address with the
PBX's LAN address and choosing an unused port:

```apache
Listen 10.20.0.10:8080
<VirtualHost 10.20.0.10:8080>
    DocumentRoot /var/www/html
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
    <LocationMatch "^/(?!xmlphonebook/)">
        Require all denied
    </LocationMatch>
</VirtualHost>
```

Enable it, check the configuration, then reload Apache:

```bash
a2ensite xmlphonebook-http
apache2ctl configtest
systemctl reload apache2
```

Set the phone to download over HTTP from `10.20.0.10:8080/xmlphonebook`. Check that the phone book URL answers and
that `/admin/` on port 8080 returns `403 Forbidden`. The module's IP rules still apply.

Give the PBX a static address: Apache cannot start, including its other sites, if the address in `Listen` is missing.

To remove the site, run `a2dissite xmlphonebook-http` and reload Apache.

## Development

```bash
composer install
composer test
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for hooks, commit conventions and releases, and [SECURITY.md](SECURITY.md) to
report a vulnerability.

## Licence

[GPL-3.0-or-later](LICENSE).
