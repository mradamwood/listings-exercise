# Notes

## Key decisions

- **One alert per buyer per property, ever.** A unique `(user_id, listing_id)` index with `insertOrIgnore`, so overlapping searches, re-listings, price changes or retries never repeat an alert. Support's "don't spam" made the duplicates question core, not optional.
- **When it fires:** the first time a *live* listing matches a search after it was saved. That covers going live, coming back on the market, or an edit into range, such as a price drop. Existing listings aren't alerted on; a saved search shows "N properties match now" instead (no backfill, like Rightmove).
- **A match:** every criterion set is met, blank means any, limits are inclusive. It's one scope shared with the listings page (I moved the controller's inline filters into it). Criteria: the brief's four plus min price, for a price range.
- **Trigger:** model observer → event → listener that runs after the transaction commits. There's no publish action, so the model is where every route meets. It's synchronous, so no worker is needed; in production it would be queued.
- **Alerts are stored records shown in-app**, as the brief allows. In production, queued email notifications would read from the same table.
- **Seeded alerts to review:** the seeder saves a search for the demo user *before* the listings go in, so `migrate --seed` produces alerts through the real observer path rather than inserted rows.
- **Fixed the auth stub:** `auth()->user()` returned `null`, despite the README, which broke policies. Avoidable here via `$request->user()`, but fixed and tested rather than worked around.

## Left out / with more time

- **Delivery frequency per search:** instant, daily, 3 days, weekly or never, as Rightmove does. I'd push back on instant-only; a daily summary answers Support. Product should choose the default.
- **Postcode + radius** (needs geocoded listings), max beds, editing searches, unsubscribe.
- **Front-end tests:** no JS tooling existed, so I added Vitest. In a real team I'd use the existing framework, not add one.

## Where it won't hold up yet

- **Each change scans every saved search:** "range or NULL" conditions index poorly. Fine for thousands. Beyond that: pre-filter on indexed region/type, then queue and chunk the work.
- **Bulk `Listing::query()->update()` fires no model events**, so it creates no alerts. An explicit publish action fixes this.
- **The saved searches page** runs one count query per search. Duplicate saves are blocked in code, not by a constraint, so two simultaneous saves could both get through.
- **Adding a criterion touches about a dozen places**, and three must agree by hand: `Listing::scopeMatching()`, `SavedSearch::scopeMatchingListing()` and `scopeWithCriteria()`. `SearchMatchingTest` catches the first two drifting apart. With more criteria, I'd make each one a small class that applies itself in all three directions, so a new criterion is one class plus its column and form field.
- **No guest handling:** Saved searches and Alerts assume a user, so they error on an unseeded database. With real auth they'd sit behind the `auth` middleware.
