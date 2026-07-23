## Summary
- Custom WordPress plugin that fetches Swagger Petstore pets via `findByStatus`.
- Admin settings for API base URL and default status, with transient caching and graceful API errors.
- Custom Elementor widget (own category) rendering a pet table with style/content controls.

## Test plan
- [ ] Install/activate plugin with free Elementor
- [ ] Configure Settings → Petstore Directory
- [ ] Add **Petstore Pet List** widget and confirm table output
- [ ] Change border/header colors and rows-per-page in the panel
- [ ] Break API base URL and confirm front-end error message
- [ ] Confirm settings save uses nonce and sanitizes input
