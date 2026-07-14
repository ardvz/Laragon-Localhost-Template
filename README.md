<div align="center">

<img src="https://api.iconify.design/solar/server-square-cloud-bold-duotone.svg?color=%233784f6" width="72" height="72" alt="YukiLabs Laragon Dashboard">

# YukiLabs Laragon Dashboard

### A clean, modern local development command center.

Monitor system resources, browse local projects, and launch Laragon virtual hosts from a polished single-file dashboard.

[![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-CDN-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Chart.js](https://img.shields.io/badge/Chart.js-Live_Metrics-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)](https://www.chartjs.org/)
[![Iconify](https://img.shields.io/badge/Iconify-Icons-1769AA?style=flat-square&logo=iconify&logoColor=white)](https://iconify.design/)
[![Single File](https://img.shields.io/badge/Architecture-Single_File-F78A32?style=flat-square)](#single-file-architecture)

</div>

---

## Preview

<table>
  <tr>
    <td width="50%" align="center">
      <strong>Light Mode</strong>
    </td>
    <td width="50%" align="center">
      <strong>Dark Mode</strong>
    </td>
  </tr>
  <tr>
    <td>
      <img src="https://i.ibb.co.com/v463nxGJ/laragon-dashboard-light.webp" alt="YukiLabs Laragon Dashboard light mode preview" width="100%">
    </td>
    <td>
      <img src="https://i.ibb.co.com/Yz2qQp3/laragon-dashboard-dark.webp" alt="YukiLabs Laragon Dashboard dark mode preview" width="100%">
    </td>
  </tr>
</table>

## Overview

YukiLabs Laragon Dashboard replaces the default Laragon landing page with a focused workspace for local development. It reads Windows system information directly from PHP, discovers projects inside the Laragon document root, and turns each directory into a direct virtual-host shortcut.

The interface is intentionally minimal, responsive, and lightweight. Everything lives inside one `index.php` file while external UI dependencies are loaded through CDN.

## Features

- Live CPU, memory, and storage monitoring
- Smooth one-second chart timeline
- Windows uptime with live seconds
- Automatic local project discovery
- Direct `.test` virtual-host shortcuts
- Framework and runtime detection
- Project search and formatted display names
- Persistent light and dark modes
- Animated bottom-curtain theme transition
- Asia/Jakarta clock in `HH:mm WIB` format
- Responsive desktop and mobile layout
- Modern hover interactions and subtle background accents
- Embedded SVG favicon served by `index.php`
- No database, build process, or asset directory

## Technology

| Layer | Technology |
| --- | --- |
| Runtime | PHP 8+ |
| Styling | Tailwind CSS via CDN |
| Charts | Chart.js via CDN |
| Icons | Iconify via CDN |
| Typography | Poppins via Google Fonts |
| Metrics | Windows PowerShell and CIM |
| Preferences | Browser `localStorage` |

## Installation

1. Back up the existing Laragon landing page.
2. Place `index.php` inside the Laragon document root:

```text
F:\Laragon\www\index.php
```

3. Start Laragon.
4. Open the local dashboard:

```text
http://localhost
```

No package installation or build command is required.

## Project Discovery

Every visible directory inside the document root is treated as a local project. Hidden folders, `vendor`, and `node_modules` are ignored.

The original folder name remains unchanged for virtual-host routing:

```text
astralis-studios -> http://astralis-studios.test
```

The dashboard formats the visible title for readability:

```text
astralis-studios -> Astralis Studios
```

Project types are detected from common files such as:

| File | Detected Type |
| --- | --- |
| `artisan` | Laravel |
| `wp-config.php` | WordPress |
| `package.json` | Node.js |
| `composer.json` | Composer |
| `index.php` | PHP |
| `index.html` | Static |

## Live Metrics

The dashboard exposes its metrics from the same file:

```text
http://localhost/?metrics=1
```

The browser uses a compensated one-second UI ticker for consistent card, progress-bar, uptime, and chart updates. Windows polling runs independently so slower system queries do not interrupt the interface animation.

Recent chart history is stored temporarily in `localStorage`, allowing the timeline to remain continuous after a page refresh.

## Theme System

The selected theme is saved in the browser and restored before the interface is rendered. Theme changes use a full-screen curtain animation:

1. The curtain enters from the bottom.
2. The current theme remains active while the page is visible.
3. The theme changes only after the curtain covers the viewport.
4. The curtain exits smoothly toward the bottom.

Chart colors, cards, typography, backgrounds, inputs, decorations, and interactions adapt to the selected theme.

## Single-File Architecture

```text
index.php
|-- Embedded favicon endpoint
|-- System metrics endpoint
|-- Project discovery
|-- Dashboard markup
|-- Tailwind configuration
|-- Custom theme styles
+-- Live dashboard scripts
```

This keeps installation simple and makes the dashboard easy to move, back up, or customize.

## Customization

The primary visual colors are defined in the inline Tailwind configuration and custom styles:

```text
Blue    #3784F6
Orange  #F78A32
```

You can also customize:

- Dashboard title and branding
- Virtual-host domain suffix
- Metrics sampling interval
- Chart history duration
- Ignored project directories
- Project framework detection
- Theme curtain timing and appearance

## Requirements

- Windows
- Laragon
- PHP 8 or newer
- PowerShell with CIM access
- JavaScript-enabled modern browser
- Internet connection for CDN resources

## Privacy

All system metrics are read locally. The dashboard does not send project names, machine information, or resource data to an external service. External requests are limited to loading the configured CDN libraries, font, icons, and badges.

## License

Use and customize this dashboard for personal or commercial local-development environments.

---

<div align="center">

Built for a faster and calmer local development workflow.

**YukiLabs | Laragon Dashboard**

</div>
