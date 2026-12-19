# Releases and upgrades

## Versioning

X2Mail follows [Semantic Versioning](https://semver.org/): `MAJOR.MINOR.PATCH`

- **MAJOR**: breaking changes
- **MINOR**: new features
- **PATCH**: bug fixes and security patches

## Installation

Download the latest release from [GitHub Releases](https://github.com/NK-IT-CLOUD/x2mail/releases) or install via the [Nextcloud App Store](https://apps.nextcloud.com/apps/x2mail). For the standalone webmail, see the [operations guide](standalone/OPERATIONS.md).

## Upgrade

Check the Apps page for updates. Automatic updates depend on the configuration of your Nextcloud instance. Before a manual upgrade, back up the application and its data, replace the app directory with the signed release and run the following commands.

```bash
occ upgrade
occ x2mail:status
```
