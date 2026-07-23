# Decision Log

## a. Tradeoff(s) noticed and how they were resolved

The brief asks for **transient caching to avoid calling the API on every render**, while also asking for **admin-configurable status** and a **rows-per-page** widget control. Caching the full filtered result and slicing rows in PHP keeps the external call count low, but means “rows per page” is a display limit—not true API pagination. I chose that intentionally: the Petstore `findByStatus` endpoint does not offer page/limit params, so client-side limiting after one cached fetch is the honest fit.

A second tension is **freshness vs. resilience**. Caching only successes would re-hammer a downed API on every view; caching short-lived error payloads (5 minutes) protects the site, at the cost of briefly showing a stale error after recovery. Settings changes clear the cache so configuration updates are not trapped behind TTL.

Status lives in **admin settings**, not as a per-widget control. That keeps Elementor controls focused on presentation (as the brief requested) and avoids proliferating cache keys per widget instance during an assessment build.

## b. Why this caching approach

**WordPress transients** are the native, dependency-free option called out in the brief. Alternatives considered:

- **Object cache / Redis** — better under load, but not guaranteed on shared hosting and heavier for a 2–6 hour exercise.
- **Custom DB table** — overkill for JSON list payloads with a short TTL.
- **No cache** — fails the rate-limit / repeated-render requirement.

Transients keyed by `md5(base_url|status)` give correct invalidation when either setting changes, without a cache plugin.

## c. First thing that would break under real-world load

**Unbounded result sets written into options-table transients.** The demo API can return large arrays; serializing them into `wp_options` on every cache write will slow autoloaded option access and inflate the options table under busy traffic. Concurrent cold-cache requests can also stampede the remote API before the first transient lands.

## d. What I would do differently with more time

- Add a soft lock / single-flight fetch to prevent cache stampedes.
- Store payloads outside autoloaded options (or use an object-cache drop-in).
- Add an admin “Clear cache” button and a health check that probes the configured base URL.
- Optional per-widget status override with explicit cache-key awareness.
- Automated smoke tests against a mocked Petstore response.
