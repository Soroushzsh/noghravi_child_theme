# ADR 004 — Separate public custom source from private installable packages

The Git repository is public. Track the custom theme modules, companion, tests,
builder and freely redistributable font with its license. The workspace itself also
contains commercial assets and private operational material. Neither the workspace
root nor the extracted full theme is a safe publication unit.

Use an allowlisted source overlay and retain the verified RC10 archive in private
storage. The public packager replaces the owned directories as a set so removed
modules cannot silently survive a rebuild. Compare its output against the internal
full-workspace build before release. A change to the private bootstrap or media
requires a new reviewed private base and an updated input hash, not a public upload.
The cost is that a public checkout alone cannot render the entire store.
