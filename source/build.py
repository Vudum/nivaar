#!/usr/bin/env python3
"""Writes every page of the Maxcure site. Edit the text here, then run:  python3 source/build.py"""
import json, pathlib
OUT = pathlib.Path(__file__).resolve().parent.parent / 'site'
DEMO = True   # set to False when the site moves to maxcurepestcontrol.com, so Google can list it
PHONE, PHONE2, MAIL = '72079 89304', '70135 55309', 'maxcurepco@gmail.com'
TEL = '+917207989304'
WA = 'href="https://wa.me/917207989304" target="_blank" rel="noopener"'   # opens a chat with the business number

LOGO = '<svg viewBox="355 0 1330 400" aria-hidden="true"><path fill="#1e93da" d="M1143 127 1270 9l407 381h-80L1270 95l-81 75z"/><path fill="#a3a2a0" d="M892 125 1017 9l407 381h-80L1017 95l-79 73z"/><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h86v78h-86zM774 234h86v78h-86zM682 318h86v78h-86zM774 318h86v78h-86z"/></svg>'

# file, name, photo, focal x %, effect, header colour, button, headline, intro, tile line, signs, steps, detail heading, detail paragraphs
I = {k:f'<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">{v}</svg>' for k,v in dict(
 call='<path d="M6.5 3h3l1.6 4.6-2 1.6a12 12 0 0 0 5.7 5.7l1.6-2L21 14.5v3A3.5 3.5 0 0 1 17.5 21 14.5 14.5 0 0 1 3 6.5 3.5 3.5 0 0 1 6.5 3z"/>',
 wa='<path d="M3.5 20.5 5 16a9 9 0 1 1 3.5 3.3z"/><path d="M9 7.8c-1 1-.6 2.9 1.5 5s4.2 2.7 5.2 1.7l-.2-1.6-2-.8-1 .9c-1-.4-1.8-1.2-2.2-2.2l.9-1-.8-2z"/>',
 mail='<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
 pin='<path d="M12 21.5c-4.5-5-7-8.2-7-11.5a7 7 0 0 1 14 0c0 3.3-2.5 6.5-7 11.5z"/><circle cx="12" cy="10" r="2.5"/>',
 clock='<circle cx="12" cy="12" r="9"/><path d="M12 7v5.3l3.5 2"/>',
 search='<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>',
 shield='<path d="M12 3 4.5 6v6c0 4.5 3.2 7.7 7.5 9 4.3-1.3 7.5-4.5 7.5-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
 lock='<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
 drop='<path d="M12 3c4 5 6 8 6 11a6 6 0 0 1-12 0c0-3 2-6 6-11z"/>',
 spray='<path d="M8 9h6v10a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2zM9 9V5h4v4M13 6h3"/><path d="M19 4v.01M19 8v.01M21.5 6v.01"/>',
 repeat='<path d="M4 11a8 8 0 0 1 14-4.5L20.5 9M20.5 4v5h-5M20 13a8 8 0 0 1-14 4.5L3.5 15M3.5 20v-5h5"/>',
 build='<path d="M5 21V4h9v17M14 10h5v11M3 21h18M8 8h3M8 12h3M8 16h3"/>',
 home='<path d="m3 11.5 9-8 9 8M5.5 9.5V20h13V9.5M10 20v-6h4v6"/>',
 factory='<path d="M3 21V10l6 4v-4l6 4V4h5v17zM7 17.5h2M12 17.5h2"/>',
 drill='<path d="M3 6h11l3 2.5-3 2.5H3zM6 11v8h4l1-8M17 8.5h4"/>',
 plug='<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4"/>',
 wind='<path d="M3 9h11a2.5 2.5 0 1 0-2.5-2.5M3 13h15a2.5 2.5 0 1 1-2.5 2.5M3 17h7a2 2 0 1 1-2 2"/>',
 bin='<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6"/>',
 grid='<path d="M4 4h16v16H4zM4 9.3h16M4 14.7h16M9.3 4v16M14.7 4v16"/>',
 spikes='<path d="M3 20h18M5 20 7 6l2 14M10 20l2-14 2 14M15 20l2-14 2 14"/>',
 eye='<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
 sun='<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
 box='<path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9zM3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
 warn='<path d="M12 4 2.5 20h19zM12 10v4.5M12 17.2v.01"/>',
 people='<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14a6.5 6.5 0 0 1 3.5 6"/>').items()}
DO = dict(termite_control='build drill plug', cockroaches='search lock drop', rats='search lock shield', bed_bugs='search spray repeat', mosquitoes='drop build wind', house_fly='search bin spray', wood_borer='drop box sun', honey_bee='eye shield lock', pigeons_birds='grid spikes drop')
P = [
 dict(f='termite_control', n='Termites', img='termites', x=72, fx='eat', tone='#2b1208', btn='Treat the wood',
  h='By the time you see them, the wood is hollow', i='Termites, or white ants, eat timber from the inside and leave only a thin shell. A gap of 0.5 mm is enough to let them into a building.',
  t='They eat wood from the inside out', signs=['Mud tubes running up a wall','Wood that sounds hollow when you tap it','Winged insects coming out of the soil','Dropped wings near windows and doors'],
  do=[('New buildings','We treat the soil in the foundation trenches, plinth and perimeter during construction, to IS 6313 Part II.'),('Finished buildings','We drill 12 mm holes along floor and wall joints about 300 mm apart and pump in the treatment, to IS 6313 Part III.'),('Woodwork and wiring','Infested frames and fixtures are drilled at 6 mm and treated. Electrical points get a powder, not a liquid.')],
  dh='How they get in', d=['Through cracks in masonry, expansion joints, plumbing openings, electrical conduits, AC points and lifts. Damp wood, pipe leaks and buried construction waste keep them going.','If you find any sign, treat it soon. They do not stop, and carpets, cupboards, cables, photo albums and even currency notes are all food.']),
 dict(f='cockroaches', n='Cockroaches', img='cockroach', x=50, fx='gel', tone='#e9e8e6', light=1, btn='Start again',
  h='Spray hits the ones you see. Gel reaches the rest.', i='Cockroaches carry bait back to the cracks where the others hide. Place a dot and watch how it works.',
  t='Gel bait that reaches the hiding place', signs=['One running when the light comes on','Cast skins and droppings in cupboards','A stale, unpleasant smell','Egg cases behind appliances'],
  do=[('Identify','German cockroaches live in kitchens and bathrooms, American ones in sewers and basements. Each needs a different plan.'),('Block and clean','We close the cracks and gaps they use, and show you which food and water sources to remove.'),('Gel and perimeter','Gel goes into cracks and hinges, exactly where they feed. A perimeter spray stops new ones coming in.')],
  dh='Why they matter', d=['Cockroaches walk across drains and then across your food. They can spread food poisoning and trigger asthma and allergies, especially in children.','Gel works twice: on the cockroach that eats it, and on the others that feed on it later in the nest.']),
 dict(f='rats', n='Rats & mice', img='rat', scene='business', x=45, fx='cctv', tone='#12170f', btn='Turn on the light',
  h='Your office at 2.47 am', i='You rarely see a rat unless the problem is already severe. They spoil far more food than they eat, and gnaw through almost anything to reach it.',
  t='Rarely seen until the problem is severe', signs=['Droppings near food, in drawers or under the sink','Shredded paper, fabric or dried plants','Chewed packets and holes in walls','Stale smells from hidden corners'],
  do=[('Inspect','We find the runs, the nests and every hole they use.'),('Seal','Openings inside and outside the building are closed, so clearing them once is enough.'),('Clear','We remove the infestation and the nesting sites, then check again.')],
  dh='What you can do tonight', d=['Keep kitchen waste in bins with tight lids. Put grain and pet food in sealed containers. Do not leave water standing.','Stop feeding birds and dogs outside while the treatment is on. It feeds the rats too.']),
 dict(f='bed_bugs', n='Bed bugs & fleas', img='bedbug', x=47, fx='sheet', tone='#3b2205', btn='',
  h='They eat while you sleep', i='Bed bugs hide in mattress seams, bed frames and wall cracks, and come out in the dark. They can live up to a year without feeding, so waiting does not work.',
  t='They can wait a year for a meal', signs=['Small itchy bumps on the face, neck, hands or arms','White eggs stuck in cracks and furniture','Bites that only show up days later','Dark spots on sheets and seams'],
  do=[('Inspect','Every seam, joint and crack near the bed, then the rest of the room.'),('Treat','Non-chemical methods together with a targeted treatment. One without the other does not finish the job.'),('Repeat','Eggs hatch in 7 to 10 days, so we come back after 15 to 20 days for the ones that were not born yet.')],
  dh='They travel with you', d=['Bed bugs move in luggage, second-hand furniture and clothes. Hotels, hostels, hospitals and cinemas all carry the risk, and a clean home gives no protection.','Do not move to another room to sleep. They follow, and then you have two rooms to treat.']),
 dict(f='mosquitoes', n='Mosquitoes & ants', img='mosquito', x=60, fx='fog', tone='#3d4508', btn='Start again', second=('ants','Ants follow a scent trail from food to nest. We follow it the other way.'),
  h='One inch of still water is all they need', i='Aedes carries dengue, Anopheles malaria and Culex filariasis. Control means the water, the walls and the air, not only the one that bit you.',
  t='Dengue and malaria start in still water', signs=['Water standing in drains, tanks, buckets or tyres','Bites in the daytime as well as the evening','For ants, a steady line to food or water','Ants appearing from skirting, tiles or sockets'],
  do=[('Larvae','Treatment of drains, sumps and any water that cannot be emptied.'),('Walls','A residual spray where adult mosquitoes rest.'),('Air','Fogging to bring the numbers down quickly across a site or street.')],
  dh='Ants are a colony, not a line', d=['Spraying the ants you see kills a few and can scatter the rest. We trace the trail to the nest and treat the colony.','Seal cracks near doors and windows, and wipe the entry point with detergent to remove the scent trail.']),
 dict(f='house_fly', n='Flies', img='fly', x=62, fx='hex', tone='#0c3206', btn='',
  h='It saw you coming', i='House flies move between waste and food all day, and carry disease from one to the other. Chasing them is pointless. Removing where they breed is not.',
  t='From the bin to your plate', signs=['Flies gathering around bins, drains or food','Numbers that rise within days','Small dark spots on walls and lights','Maggots in waste or drains'],
  do=[('Find the source','Bins, drains and waste areas where they lay eggs.'),('Remove it','We treat or clear every breeding place first.'),('Deal with the adults','Fly bait, traps or a residual spray, chosen for the type of fly.')],
  dh='For kitchens and restaurants', d=['One fly on a table can cost you a customer. Clean drains, covered bins and screened doors do half the work.','Different flies need different control, so we identify them before we treat.']),
 dict(f='wood_borer', n='Wood borer & silverfish', img='borer', x=52, fx='powder', tone='#4a2f1c', btn='Treat the wood', second=('silverfish','Silverfish eat paper, glue, linen and stored food. They are fast, shy and love damp.'),
  h='That dust under the cupboard is the cupboard', i='Borer larvae live inside timber for years, cutting tunnels until it turns to powder. Often the first sign appears a few years after new furniture is fitted.',
  t='Furniture turning to powder', signs=['Yellowish powder falling from furniture','Small round holes in wood','Pepper-like specks near books and clothes','Irregular holes in paper or fabric'],
  do=[('Spot treatment','Treatment applied directly to the affected wood by a trained technician.'),('Isolate','Badly infested pieces are moved out before the rest of the house is affected.'),('Dry it out','Damp, unventilated spaces attract both pests. We show you where to fix them.')],
  dh='Silverfish are quieter', d=['They grow to 12 to 19 mm and hide in dark, damp places such as bathrooms, lofts and stored boxes. You may not know how many there are for a long time.','They eat starches and sugars: book glue, linen, silk, even food in unopened packets.']),
 dict(f='honey_bee', n='Honey bees & snakes', img='bee', x=62, fx='swarm', tone='#22417a', btn='Move the nest',
  h='A friend, until it nests in your balcony', i='Bees pollinate the food we eat. We act only when a nest is in a home, an office or a place where people could be stung.',
  t='Nests taken down by trained people', signs=['A nest on a ledge, duct, tree or balcony','Bees using one small opening in a wall','Woodpiles, debris or tall grass where snakes hide','Gaps under doors and around outbuildings'],
  do=[('Assess','We look at the nest, the height and who is nearby before we touch anything.'),('Remove','Trained technicians treat and remove the nest safely.'),('Seal','Any opening of a quarter inch or more is closed with mesh or sealant so they do not return.')],
  dh='About snakes', d=['Snakes come for shelter and for rats. Clear woodpiles, debris and tall grass, and seal openings into the house, and they will move on.','If you can see a snake now, keep people and pets away and do not try to catch it. Call for trained help.']),
 dict(f='pigeons_birds', n='Pigeons, birds & spiders', img='pigeon', x=62, fx='net', tone='#26243f', btn='Lift the net',
  h='They remember your ledge', i='Pigeon droppings eat into walls, and nests block gutters and drains. The lasting answer is to close the space to them.',
  t='Netting that keeps ledges clean', signs=['Droppings on ledges, cars and AC units','Nests in ducts, shafts or balconies','Blocked gutters and drains','Webs returning in the same corners'],
  do=[('Netting','Strong netting across balconies, shafts and open areas.'),('Spikes and covers','Anti-nesting spikes on ledges, and covers for chimney pots and ducts.'),('Gel','Bird-proofing gel where a net would spoil the look of the building.')],
  dh='Cleaning alone does not work', d=['Birds return to the place where they have nested before. Once the ledge is cleaned it has to be closed, or the problem starts again.','Remove the food as well. Open grain, rice and waste bring them back.']),
]
W = [
 dict(f='residential', btn='Protect this home', n='Homes', img='homes', x=72, tone='#4a3112', h='Every home has more doors than you think', i='Flats, villas, duplexes and independent houses. A clean home attracts them too.',
  mix={'roach': 7, 'ant': 22, 'mosquito': 5, 'fly': 3}, msg='This is what wants to live with you',
  lh='We look after', li=['Flats and gated communities','Villas and duplexes','Independent houses','Homes under construction']),
 dict(f='commercial', btn='Protect this business', n='Businesses', img='business', x=45, tone='#2e1a05', h='Your customers notice before you do', i='One pest in front of a customer can damage a reputation you spent years building.',
  mix={'fly': 9, 'roach': 6, 'rat': 1, 'mosquito': 3}, msg='One of these on a table is enough',
  lh='We work with', li=['Restaurants and hotels','Hospitals and clinics','Offices and government buildings','Schools and colleges','Shops, banks and department stores']),
 dict(f='industrial', btn='Protect this plant', n='Industry', img='industry', x=55, tone='#171f3d', h='Clean plants start with the smallest gaps', i='Our founders come from pharma research. They know what contamination costs, and why every visit needs a record.',
  mix={'rat': 2, 'roach': 6, 'ant': 20, 'fly': 4}, msg='Stock and raw materials feed them',
  lh='We work with', li=['Pharmaceutical plants','Food and beverage processing','Warehouses and logistics','Small and large factories']),
]
CALL = [('Free consultation','We listen, then inspect.')]

def shell(f, title, desc, body, cur='', js='fx.js', tone='#111110', preload=''):
    nav = [('services','Services'),('residential','Homes'),('commercial','Businesses'),('industrial','Industry'),('about','About'),('contact_us','Contact')]
    mk = lambda a,b: f'<a href="{a}.html"' + (' aria-current="page"' if a == cur else '') + f'>{b}</a>'
    top = f'<header class="top"><a class="logo" href="index.html">{LOGO}<span>Maxcure<br>Pest Control</span></a><nav aria-label="Main">' + ''.join(mk(*n) for n in nav) + f'<a class="tel" href="tel:{TEL}">{I["call"]}{PHONE}</a></nav><details class="menu"><summary>Menu</summary><ul>' + ''.join(f'<li>{mk(*n)}</li>' for n in nav) + '</ul></details></header>'
    sv = ''.join(f'<a href="{p["f"]}.html">{p["n"].replace("&","&amp;")}</a><br>' for p in P)
    ld = json.dumps({"@context":"https://schema.org","@type":"LocalBusiness","name":"Maxcure Pest Control","telephone":TEL,"email":MAIL,"address":{"@type":"PostalAddress","streetAddress":"H.No 2-99, Behind Panchayat Office, Nijampet","addressLocality":"Hyderabad","postalCode":"500090","addressCountry":"IN"}})
    html = f'''<!DOCTYPE html>
<html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{title}</title><meta name="description" content="{desc}">
{'<meta name="robots" content="noindex">' if DEMO else ''}
<meta name="theme-color" content="{tone}">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..700&display=swap">
<link rel="stylesheet" href="style.css">{preload}
<script type="application/ld+json">{ld}</script></head>
<body style="--tone:{tone}">
{body.replace('@TOP@', top)}
<footer><div><b>Maxcure Pest Control</b><br>H.No 2-99, Behind Panchayat Office,<br>Nijampet, Hyderabad 500090<br><a href="tel:{TEL}">{PHONE}</a><br><a href="mailto:{MAIL}">{MAIL}</a></div><div class="sv">{sv}</div><div>{''.join(f'<a href="{a}.html">{b}</a><br>' for a,b in nav)}</div></footer>
<div class="bar"><a class="btn" href="tel:{TEL}">{I["call"]}Call now</a><a class="btn w" {WA}>{I["wa"]}WhatsApp</a></div>
<script src="{js}" defer></script>
</body></html>'''
    (OUT / f'{f}.html').write_text(html)

e = lambda s: s.replace('&', '&amp;')
def tile(p): return f'<a href="{p["f"]}.html"><img src="img/{p["img"]}.webp" alt="" loading="lazy" style="object-position:{p["x"]}% 50%"><div><h3>{e(p["n"])}</h3><p>{p.get("t") or ""}</p></div></a>'
CTA = f'<section class="band call"><div><h2>Seen something? Tell us.</h2><p>The consultation is free.</p></div><div><a class="btn k" {WA}>{I["wa"]}WhatsApp us</a><a class="btn w" href="tel:{TEL}">{I["call"]}Call {PHONE}</a></div></section>'
def CERT(btn=True): return '<section class="band proof"><div><h2>Trained by the Government of India’s plant health institute</h2><p>Managing partner K. Ganapati Reddy completed the certificate course in Urban Integrated Pest Management at the National Institute of Plant Health Management, Hyderabad, in September 2014.</p>' + ('<a class="btn k" href="about.html">Meet the team</a>' if btn else '') + '</div><div class="tilt"><figure><img src="img/certificate.webp" alt="Certificate in Urban Integrated Pest Management, National Institute of Plant Health Management" width="948" height="638" style="height:auto" loading="lazy"></figure></div></section>'
def opening(d, fx, extra='', ctl=''):
    cls = 'open light' if d.get('light') else 'open'
    return f'''<section class="{cls}">@TOP@</section>
<section class="stage" data-fx="{fx}" data-x="{d['x']}" {extra} aria-label="Interactive picture"><img src="img/{d.get('scene',d['img'])}.webp" alt="" style="object-position:{d['x']}% 50%">{ctl}<div class="ctl"><span aria-live="polite">{e(d['n'])}</span>{f'<button type="button">{d["btn"]}</button>' if d.get('btn') else ''}</div></section>
<section class="{cls}"><div class="ttl"><h1>{d['h']}</h1><p>{d['i']}</p></div></section>'''

# home
shell('index', 'Maxcure Pest Control, Hyderabad', f'Termites, cockroaches, rats, bed bugs and more, cleared from homes and businesses in Hyderabad. Free consultation: {PHONE}.',
 f'''<section id="hero">@CV@@TOP@<div class="say"><h1 id="head">They wait for the lights to go off</h1><p id="sub">Maxcure finds and clears the pests in your home or business in Hyderabad.</p><a class="btn w" href="contact_us.html">Get a free consultation</a></div>
<div class="ctl"><span id="found" role="status">Move the torch across the floor</span><button id="sw" type="button" aria-pressed="false"><i></i><b>Turn on the light</b></button></div></section>
<main><section class="band"><div class="head"><h2>What have you seen?</h2><p>Pick your pest. Each page shows how it lives, the signs to look for and how we clear it.</p></div><div class="tiles">{''.join(map(tile,P))}</div></section>
{CERT()}
<section class="band"><div class="head"><h2>Where we work</h2></div><div class="tiles places">{''.join(tile(dict(w,t=w['li'][0]+', '+w['li'][1].lower()+' and more')) for w in W)}</div></section>{CTA}</main>'''.replace('@CV@','<canvas aria-hidden="true"></canvas>'), js='home.js', tone='#0b0a09')
h = (OUT/'index.html'); h.write_text(h.read_text().replace('<script src="home.js" defer></script>','<script src="roach.js" defer></script><script src="home.js" defer></script><script src="fx.js" defer></script>'))

# services
shell('services', 'Pest control services in Hyderabad | Maxcure', 'Termite, cockroach, bed bug, rodent, mosquito, fly, wood borer, bee and bird control in Hyderabad.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>What we clear</h1><p>Nine services. Open one to see it up close.</p></div><div class="strips">{''.join(map(tile,P))}</div></section>
<main><section class="band cols"><div><h2>We start with the cause, not the spray</h2></div><div class="more"><p>We look for the way in, the water, the food and the hiding place. Sealing and cleaning come first. Treatment comes next, chosen for the pest. Then we record the work, check again and tell you what we found.</p><p>Also ask us about moths, carpet beetles, wasps, hornets and lizards.</p></div></section>{CERT()}{CTA}</main>''', cur='services')

# one page per pest
for k,p in enumerate(P):
    n = P[(k+1) % len(P)]
    extra = '<div class="sheet"></div><div class="pull" aria-hidden="true"><svg width="26" height="16" viewBox="0 0 26 16"><path d="M8 1 1 8l7 7M18 1l7 7-7 7" fill="none" stroke="#111110" stroke-width="2.5"/></svg></div><input class="grab" type="range" min="4" max="96" value="96" aria-label="Pull back the sheet">' if p['fx']=='sheet' else ''
    second = f'<figure><img class="pair" src="img/{p["second"][0]}.webp" alt="{p["second"][0]}" loading="lazy"><p style="margin-top:16px">{p["second"][1]}</p></figure>' if p.get('second') else f'<img class="pair" src="img/{p["img"]}.webp" alt="" loading="lazy" style="object-position:{p["x"]}% 50%">'
    shell(p['f'], f'{e(p["n"])} control in Hyderabad | Maxcure', p['i'].replace('"',''),
     f'''{opening(p,p['fx'],'',extra)}
<main><section class="band cols"><h2>Signs to look for</h2><ul class="signs" style="margin-top:0">{''.join(f'<li>{I["warn"]}<span>{s}</span></li>' for s in p['signs'])}</ul></section>
<section class="band do"><h2>How we clear them</h2><ol>{''.join(f'<li>{I[ic]}<h3>{a}</h3><p>{b}</p></li>' for (a,b),ic in zip(p['do'],DO[p['f']].split()))}</ol></section>
<section class="band cols"><div class="more"><h2>{p['dh']}</h2>{''.join(f'<p>{x}</p>' for x in p['d'])}<p style="margin-top:30px"><a class="btn" {WA}>{I['wa']}WhatsApp us about this</a></p></div>{second}</section>
<a class="next" href="{n['f']}.html"><img src="img/{n['img']}.webp" alt="" loading="lazy" style="object-position:{n['x']}% 50%"><div><p>Next</p><h2>{e(n['n'])}</h2></div></a></main>''', cur='services', tone=p['tone'])

# one page per kind of place
for k,w in enumerate(W):
    n = W[(k+1) % 3]
    shell(w['f'], f'Pest control for {w["n"].lower()} in Hyderabad | Maxcure', w['i'],
     f'''{opening(w,'glass',"data-on='"+w['btn']+"' data-msg='"+w['msg']+"' data-mix='"+json.dumps(w['mix'])+"'")}
<main><section class="band cols"><h2>{w['lh']}</h2><ul class="sect">{''.join(f'<li>{x}</li>' for x in w['li'])}</ul></section>
<section class="band do"><h2>How it works</h2><ol><li>{I['search']}<h3>Inspect</h3><p>We find the entry points, the water, the food and the hiding places.</p></li><li>{I['lock']}<h3>Block, then treat</h3><p>Sealing, cleaning and other non-chemical steps first. Then the right treatment for the pest.</p></li><li>{I['eye']}<h3>Monitor</h3><p>We record what we did, keep checking, and tell you what we find.</p></li></ol></section>
<section class="band"><div class="head"><h2>Common pests</h2></div><div class="tiles">{''.join(tile(P[i]) for i in ([0,3,1],[1,5,2],[2,8,4])[k])}</div></section>{CTA}
<a class="next" href="{n['f']}.html"><img src="img/{n['img']}.webp" alt="" loading="lazy" style="object-position:{n['x']}% 50%"><div><p>Next</p><h2>{n['n']}</h2></div></a></main>''', cur=w['f'], tone=w['tone'])

# about (also covers the old "why us" and "gallery" pages)
TEAM=[('K. Ganapati Reddy','M.Sc, Managing Partner'),('K. Babitha','M.Sc, B.Ed, IT'),('T. Vasudeva Reddy','M.B.A, Marketing'),('T. Vijaya Madhuri','B.Sc, Accounts')]
shell('about','About Maxcure Pest Control, Hyderabad','Maxcure was started by chemists with experience in pharma research and pest control.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Pest control run by chemists</h1><p>Maxcure was started by professionals from pharma research, with master’s degrees in organic chemistry. They know what goes into a treatment, and why it matters around your family.</p></div></section>
<main>{CERT(False)}
<section class="band cols"><img class="pair" src="img/certificate-day.webp" alt="K. Ganapati Reddy receiving the certificate" loading="lazy"><div class="more"><h2>What you can expect</h2><p>A licensed company and trained technicians who explain what they are doing. Work carried out with care for the environment, at a fair price.</p><p>We follow ISO standards and industry best practice. You may also know us by our earlier name, Safest Pest Control Services.</p></div></section>
<section class="band" style="padding-top:0"><h2>The team</h2><ul class="people">{''.join(f'<li><h3>{a}</h3><p>{b}</p></li>' for a,b in TEAM)}</ul></section>{CTA}</main>''', cur='about')

# contact
QA=[('Is the consultation really free?','Yes. Tell us what you have seen and we will advise you and arrange an inspection.'),
 ('What should I send you?','A photo of the pest, or of the damage, droppings or wings. Tell us which room it is in and how long you have noticed it.'),
 ('Will one treatment be enough?','It depends on the pest. Bed bug treatment, for example, is repeated after 15 to 20 days because eggs hatch in 7 to 10 days. We tell you before we start.'),
 ('Do you treat buildings under construction?','Yes. Anti-termite treatment works best before the floor is laid. We follow IS 6313 Part II for new buildings and Part III for finished ones.'),
 ('Do you work with restaurants, hospitals and factories?','Yes. We look after homes, businesses and industrial sites, including pharma and food processing.'),
 ('What can I do before you arrive?','Cover food, clear the space under sinks and beds, and do not spray anything yourself. Sprays can scatter the pests and make them harder to find.')]
CARDS=[('wa','WhatsApp','Send a photo, get advice',WA,'Open chat'),('call','Call',f'{PHONE}<br>{PHONE2}',f'href="tel:{TEL}"','Call now'),('mail','Email',MAIL.replace('@','<wbr>@'),f'href="mailto:{MAIL}"','Write an email'),('pin','Visit','Behind Panchayat Office, Nijampet, Hyderabad 500090','href="https://www.google.com/maps/search/?api=1&amp;query=Panchayat+Office+Nijampet+Hyderabad+500090" target="_blank" rel="noopener"','Get directions')]
shell('contact_us','Contact Maxcure Pest Control, Hyderabad',f'Call {PHONE}, WhatsApp or email us for a free pest control consultation in Hyderabad.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Talk to us</h1><p>Seen a pest, or only the signs of one? Ask us. Advice and the first consultation are free.</p></div>
<div class="cards">{''.join(f'<a {h}>{I[k]}<h2>{t}</h2><p>{d}</p><b>{b}</b></a>' for k,t,d,h,b in CARDS)}</div></section>
<main><section class="band cols"><div><h2>Send an enquiry</h2><p class="lead">Tell us a little and we will get back to you.</p>
<ol class="next3"><li>{I['mail']}<div><h3>You write</h3><p>Name, phone and what you have seen.</p></div></li><li>{I['call']}<div><h3>We call</h3><p>To understand the problem and fix a time.</p></div></li><li>{I['search']}<div><h3>We inspect</h3><p>Then explain the treatment before starting it.</p></div></li></ol></div>
<form id="ask" data-to="{MAIL}"><div class="two"><p><label for="name">Name</label><input id="name" name="name" required autocomplete="name"></p><p><label for="phone">Phone</label><input id="phone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" pattern="[0-9+ ]{{8,}}" title="Enter a phone number"></p></div>
<div class="two"><p><label for="place">Place</label><select id="place" name="place"><option>Home</option><option>Business</option><option>Industry</option></select></p><p><label for="pest">Pest</label><select id="pest" name="pest"><option>Not sure</option>{''.join(f'<option>{e(p["n"])}</option>' for p in P)}</select></p></div>
<p><label for="msg">Your question</label><textarea id="msg" name="msg" rows="5"></textarea></p>
<button class="btn">{I['mail']}Email this enquiry</button>
<div id="sent" hidden tabindex="-1"><p>Your email app should now be open with the message ready. Press send there.</p><p>Nothing opened? <button type="button" id="copy">Copy the message</button> and send it to <a href="mailto:{MAIL}">{MAIL}</a>.</p></div></form></section>
<section class="band do cols"><h2>Common questions</h2><div class="qa">{''.join(f'<details{" open" if n==0 else ""}><summary>{q}</summary><p>{a}</p></details>' for n,(q,a) in enumerate(QA))}</div></section>
<section class="where"><iframe title="Map of Nijampet, Hyderabad" src="https://www.google.com/maps?q=Panchayat+Office+Nijampet+Hyderabad+500090&amp;z=15&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><div><h2>Find us</h2><p>H.No 2-99, Behind Panchayat Office,<br>Nijampet, Hyderabad 500090</p><a class="btn" {CARDS[3][3]}>{I['pin']}Get directions</a></div></section></main>''', cur='contact_us')

for old in ('why_us','gallery'):
    (OUT/f'{old}.html').write_text('<!DOCTYPE html><meta charset="utf-8"><title>Maxcure Pest Control</title><meta http-equiv="refresh" content="0;url=about.html"><a href="about.html">About Maxcure</a>')
print(len(list(OUT.glob('*.html'))), 'pages written')
