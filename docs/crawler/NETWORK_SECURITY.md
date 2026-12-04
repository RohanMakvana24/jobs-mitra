# Network security

Source diagnostics require explicit permission for the current configuration. The probe validates exact approved hosts, uses a bounded DNS resolver, rejects non-global addresses, pins cURL to a checked address, validates every redirect and caps duration and headers. It sends HEAD, disables proxies and forwards no application credentials. Future Python execution must implement equivalent per-hop checks and network egress restrictions.
