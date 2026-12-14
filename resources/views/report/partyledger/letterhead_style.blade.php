{{-- Styles for letterhead.blade.php and the foot of the page. Goes inside <style>. --}}
.letterhead, .partybox, .facts table { width: 100%; border-collapse: collapse; }
.letterhead td { border: 0; padding: 0; vertical-align: middle; }
.letterhead { border-bottom: 2px solid #222; }
.letterhead td { padding-bottom: 6px; }
.company    { font-size: 15px; font-weight: bold; }
.doc-title  { text-align: center; font-size: 12px; font-weight: bold; letter-spacing: 1px; margin: 8px 0; }
.partybox   { margin-bottom: 8px; }
.partybox > tbody > tr > td, .partybox > tr > td { border: 1px solid #333; padding: 5px 7px; vertical-align: top; }
.party-name { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
.facts table td { border: 0; padding: 1px 0; }
.facts table td + td { text-align: right; }
.facts table tr.due td { border-top: 1px solid #333; padding-top: 4px; font-size: 11px; font-weight: bold; }
.pageno     { position: fixed; bottom: -22px; right: 0; font-size: 8px; color: #555; }
.pageno:after { content: "Page " counter(page); }
.signs      { page-break-inside: avoid; }
