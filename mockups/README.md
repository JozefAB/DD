# Dick Doodle — design mock-ups

Open `index.html` to compare all three directions, or open a concept directly:

1. `atelier.html` — **Cumbrian Atelier**: warm, tactile and editorial.
2. `archive.html` — **The Archive**: precise, typographic and institutional.
3. `field-notes.html` — **Field Notes**: immersive, rural and story-led.
4. `homepage.html` — **Richard's Home Page**: a turn-of-the-century personal site.
5. `homemade-catalogue.html` — **Doodle's Drawings**: desktop-published mail-order catalogue.
6. `art-corner.html` — **Dick's Art Corner**: cottage blog and corkboard shop.
7. `template-gallery.html` — **The Contemporary Gallery**: premium gallery template, badly customised.
8. `template-retreat.html` — **Mindful Forms**: wellness/lifestyle template applied to Richard's work.
9. `template-local-business.html` — **The Art Specialist**: generic local-business template and sales funnel.

Each page is responsive and includes working medium filters, mobile navigation,
add-to-bag feedback and a bag drawer. Field Notes also includes a working
newsletter interaction.

Directions 4–6 deliberately reproduce amateur typography, photography,
decoration and information hierarchy. Their responsive grids, focusable controls,
image handling and interactions remain modern and reliable.

Directions 7–9 imitate drag-and-drop website builders. Their layouts are
structurally competent, but Richard has chosen unsuitable fonts, forced his
photographs into preset crops, overfilled text blocks and retained template
language or components that do not quite fit the subject.

For the most reliable local preview, serve the directory rather than opening it
directly from disk:

```bash
python3 -m http.server 4173 --directory mockups
```

Then visit `http://127.0.0.1:4173/`.

## Shared content assumptions

- Richard began keeping his first notebook in 1974.
- The current studio register has reached work number 847.
- All works are one-off originals, signed, dated and numbered.
- Every order includes a signed certificate of authenticity and tracked UK delivery.
- Newlands Valley is used as Richard's fictional home and studio location.

These are design-stage details and can be revised before Bagisto implementation.
