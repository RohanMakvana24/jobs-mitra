# Source permission policy

An authorized reviewer records ownership, terms, robots, scope and review expiry. Diagnostic permission is explicit and tied to a specific configuration revision. Unofficial sources are discovery inputs.

## Public RSS endpoints

A public RSS endpoint explicitly listed in `CRAWLER_PUBLIC_RSS_URLS` may run without a permission-review record. It is still bound by every transport control: exact approved hostnames, HTTPS only, robots.txt checks, redirect revalidation, response-size limits and a minimum interval of 60 minutes. The allowlist is empty unless an operator opts in. Any endpoint not on that list still requires an approved review of the current configuration.
