# Admin architecture

The Next.js admin route group renders a dedicated workspace inside the existing frontend. Admin login sits outside the protected workspace. Server-rendered routes resolve the current identity and permissions from Laravel with cookies and uncached requests. Auth and admin API requests share the existing same-origin Next.js rewrite. There is no separate identity database or authorization system.

Laravel owns administrative authorization. The admin namespace uses the Sanctum guard, its session authentication middleware and the web session, then checks verified active admin access and the relevant capability. Web route middleware provides CSRF protection on mutations. Each account's session version invalidates existing sessions after covered privilege or status changes.
