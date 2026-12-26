# Conectarea cu panoul VITIM AI — în așteptare

Stare: **nimic de instalat încă**. FUMURI este construit în PHP simplu, iar conectorul în două sensuri al
panoului VITIM AI (ai.vitim.ro) există deocamdată doar pentru Laravel (`Aerodeck112/vitim`, `connectors/laravel/`,
versiunea 2.0.1; instalarea de referință este în `Aerodeck112/sevaliamedica`).

Când apare varianta pentru PHP simplu, ea va aduce același lucru:

- **site → panou:** semnalul orar (versiuni, spațiu liber: pentru monitorizare), opțional cererile din formulare;
- **panou → site:** remedieri SEO dintr-o listă fixă, la o adresă semnată (`POST /vitim/command`), care completează
  doar ce lipsește din paginile publice.

De pregătit de pe acum, ca instalarea să fie scurtă:

- un loc pentru secret în configurarea de pe server (`VITIM_CONNECTION_CODE`), niciodată în depozit;
- lista căilor publice care afișează date personale și nu trebuie atinse niciodată;
- **Date personale.** Comenzile și conturile clienților rămân în platformă. `Vitim::lead()` se folosește doar la formularele de contact, cu mențiune în politica de confidențialitate și cu `marketing_consent` trimis doar când omul a bifat explicit acordul.

Nu implementa un conector propriu în acest depozit: protocolul (semnătură, listă de acțiuni) se ține într-un singur
loc, în `Aerodeck112/vitim`.
