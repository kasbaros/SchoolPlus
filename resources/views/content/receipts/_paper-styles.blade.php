{{-- Receipt paper styles: plain CSS that dompdf understands too. Ink is fixed (paper is white in dark mode). --}}
.rc-paper { position: relative; box-sizing: border-box; width: 148mm; min-height: 200mm; padding: 11mm 11mm 9mm; background: #fff; color: #0F172A;
  font-family: 'DejaVu Sans', 'Inter', system-ui, sans-serif; font-size: 9.5pt; line-height: 1.4; overflow: hidden; }
.rc-paper table { width: 100%; border-collapse: collapse; }
.rc-paper td, .rc-paper th { vertical-align: top; padding: 0; }
.rc-head { border-bottom: 2px solid #0F172A; }
.rc-head td { padding-bottom: 4mm; }
.rc-logo { width: 22mm; padding-right: 3mm; }
.rc-logo img { max-width: 22mm; max-height: 18mm; }
.rc-school-name { font-size: 12.5pt; font-weight: bold; letter-spacing: .01em; }
.rc-muted { color: #475569; font-size: 8.5pt; }
.rc-title { text-align: right; width: 44mm; }
.rc-word { font-size: 15pt; font-weight: bold; letter-spacing: .14em; }
.rc-no { font-size: 10.5pt; font-weight: bold; font-family: 'DejaVu Sans Mono', ui-monospace, monospace; margin-top: 1mm; }
.rc-tag { display: inline-block; margin-top: 1.5mm; padding: .6mm 2mm; border: 1px solid #0F172A; border-radius: 1mm; font-size: 7pt; font-weight: bold; letter-spacing: .06em; }
.rc-amount td { padding: 5mm 0 4mm; }
.rc-label { color: #475569; font-size: 7.5pt; text-transform: uppercase; letter-spacing: .06em; }
.rc-big { font-size: 20pt; font-weight: bold; letter-spacing: -.01em; margin-top: .5mm; }
.rc-words { font-style: italic; color: #334155; margin-top: .5mm; }
.rc-date { text-align: right; width: 34mm; }
.rc-strong { font-weight: bold; font-size: 10.5pt; }
.rc-grid { margin-top: 1mm; }
.rc-grid th { width: 22mm; text-align: left; font-weight: normal; color: #475569; font-size: 8.5pt; padding: 1.6mm 0; border-bottom: 1px solid #E2E8F0; }
.rc-grid td { padding: 1.6mm 0; border-bottom: 1px solid #E2E8F0; }
.rc-balance td { padding: 3mm 3mm; background: #F1F5F9; border-radius: 1.5mm; }
.rc-balance { margin-top: 4mm; }
.rc-cancel-note { margin: 3mm 0 0; padding: 2mm 3mm; border: 1px solid #B91C1C; color: #991B1B; font-size: 8.5pt; }
.rc-sign { margin-top: 12mm; }
.rc-sigline { width: 58mm; text-align: center; }
.rc-line { border-bottom: 1px solid #0F172A; height: 9mm; margin-bottom: 1mm; }
.rc-foot { margin-top: 8mm; padding-top: 2mm; border-top: 1px dashed #CBD5E1; color: #64748B; font-size: 7.5pt; }
.rc-void { position: absolute; top: 78mm; left: 0; right: 0; text-align: center; font-size: 46pt; font-weight: bold; letter-spacing: .12em;
  color: rgba(185, 28, 28, .16); transform: rotate(-24deg); }
