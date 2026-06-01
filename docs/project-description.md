# SaaS Platform: Short-Term Rental Hosts

## Summary

I am building HostShield (hostshield.store) — a physical key lock box for Airbnb and short-term rental hosts, sold on Amazon and via my own website.

Each lock box has a unique QR code. When a guest scans it, they are taken to a mobile-friendly page showing the host's house rules, wifi password, check-in instructions, and a Google Map with local tips — no app needed, no login required.

I need one complete web platform built. It includes two parts: a host SaaS dashboard, and a guest-facing QR page — all in one project.

## Tech-stack

- Laravel 13
- Livewire 4 starter kit
- MySQL database
- Pest for testing

## What Needs to Be Built

HOST PLATFORM
- Registration: host enters unique activation code from the box, creates account, QR activates
- Dashboard: edit house rules, wifi, check-in/out times, photos, emergency contact
- Google Maps with custom Points of Interest (restaurants, transport, shops, pharmacies)
- AI writing assistant (Anthropic Claude API) — helps hosts write rules and descriptions
- QR scan counter: host sees total scans and last scan date
- Multiple properties: one account, many properties, each with own QR
- Stripe subscriptions: free tier (1 property) + $2.99/month per additional property

GUEST QR PAGE
- Opens at URL `/g/[unique-code]` when guest scans QR on lock box
- Mobile-optimised, fast load under 2 seconds, no login required
- Shows: house rules, wifi (tap to copy), check-in/out times, photos, Google Map with POI
- If QR not activated: "This property is not yet set up. Please contact your host."

MULTILANGUAGE
- Guest page opens in English by default
- On-demand language selector: guest taps to translate instantly
- AI pre-translation: when host saves page, Claude API translates and stores in MySQL
- Each language version manually editable for SEO optimization
- Languages: English, Spanish, German, French, Italian, Russian, Ukrainian
- Fallback: Google Translate API