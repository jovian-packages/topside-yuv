# Security Policy

## Supported versions

Venusian is pre-1.0. No 0.x release receives security fixes or advisories. Fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Use **Report a vulnerability** on this repository's **Security** tab to report it privately. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, and steps to reproduce. Reports are read and
weighed for the release line in development. Before 1.0 there is no response-time commitment.

## Security model

- **Native memory.** The converter wraps the source and destination addresses supplied by Topside. Their owners must keep both allocations alive throughout conversion. The destination must be writable. Never accept raw addresses from untrusted input.
- **Frame geometry.** Check dimensions, positive row pitches and buffer capacities before presenting a frame. Both buffers must cover the full frame. The converter offsets both addresses to the supplied rectangle and relies on Topside to keep it inside the frame.
- **Partial updates.** Initialise a new target with a full frame. Later updates leave other pixels untouched. Treat row padding and the unused XBGR byte as unspecified.
- **Reports.** Include PHP, ext-yuv and libyuv versions, the formats, dimensions, pitches and update rectangle. Use synthetic pixels and omit raw addresses and private screen contents.
