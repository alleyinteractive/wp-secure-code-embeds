# Changelog

All notable changes to `Secure Code Embeds` will be documented in this file.

## Unreleased

- Add syntax highlighting via the CodeMirror editor that ships with WordPress.
- Add instructions for coding agents that write embed code, with a link and a copy button in the code embed editor.

## 0.1.3 - 2026-12-10

- Release builds no longer include a `vendor` directory. Install the plugin with Composer; copying a built branch or tag into a site without Composer is no longer supported.
- Use the parent project's autoloader instead of the plugin's own `vendor` directory when the plugin is installed with Composer, fixing conflicts with the project's own dependency versions (for example, `laminas/laminas-validator` 2.x).
- Remove the unused `mantle-framework/support` runtime dependency.

## 0.1.2 - 2026-12-07

- Fix body code being altered by content filters such as `wptexturize()`, which broke inline scripts containing `<` and `&&`.

## 0.1.1 - 2026-11-25

- Allow `alleyinteractive/wp-type-extensions` ^4.0 in addition to ^5.0.

## 0.1.0 - 2026-11-25

- Initial release
