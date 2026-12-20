#!/usr/bin/env python3
"""Writes every page of the Maxcure site. Edit the text here, then run:  python3 source/build.py"""
import json, pathlib
OUT = pathlib.Path(__file__).resolve().parent.parent / 'site'
DEMO = True   # set to False when the site moves to maxcurepestcontrol.com, so Google can list it
BASE = 'https://www.maxcurepestcontrol.com/'   # used for the sitemap once DEMO is False
PHONE, MAIL = '72079 89304', 'maxcurepco@gmail.com'
ADDR = 'H.No 2-99, Ground Floor, Behind Panchayat Office'
LICENCE, GSTIN = '125/2017', '36ABFFM4381G1Z6'
# Names the owner gave. Show only those who have agreed to be named; an empty list hides the section.
CLIENTS = []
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
# What people type into Google: page title, then description
SEO = dict(
 termite_control=('Termite treatment in Hyderabad | Anti-termite pest control','Anti-termite treatment in Hyderabad before and after construction, to IS 6313. Termite control by inspection, drilling and soil treatment.'),
 cockroaches=('Cockroach control in Hyderabad | Gel treatment','Cockroach control in Hyderabad for kitchens, homes, restaurants and offices. Cockroach gel treatment, cleaning advice and sealing, with targeted treatment where appropriate.'),
 rats=('Rat control in Hyderabad | Rodent control services','Rat and mice control in Hyderabad for homes, offices, restaurants and warehouses. Rodent control by inspection, sealing and removal.'),
 bed_bugs=('Bed bug treatment in Hyderabad | Bed bug control','Bed bug treatment in Hyderabad for homes, hostels and hotels, with follow-up visits recommended after inspection.'),
 mosquitoes=('Mosquito control in Hyderabad | Fogging and larvae treatment','Mosquito control in Hyderabad: larvae treatment, residual spray and fogging for homes, apartments and businesses.'),
 house_fly=('Fly control in Hyderabad | Restaurants and kitchens','House fly control in Hyderabad for restaurants, kitchens and food businesses. Source removal, bait, traps and residual spray.'),
 wood_borer=('Wood borer treatment in Hyderabad | Furniture and silverfish','Wood borer and silverfish treatment in Hyderabad for furniture, cupboards, doors and books.'),
 honey_bee=('Honey bee removal in Hyderabad | Bee nest relocation','Honey bee nest removal in Hyderabad for homes, apartments and offices, with relocation first wherever it is practical.'),
 pigeons_birds=('Pigeon netting in Hyderabad | Bird control for balconies','Pigeon netting, bird spikes and bird control in Hyderabad for balconies, ducts, apartments and buildings.'),
 ants=('Ant control in Hyderabad | Ant treatment for homes','Ant control in Hyderabad for homes, kitchens and offices. Bait that reaches the nest, and sealing of entry points.'))
# Simple questions people ask, answered on each service page
ASK = dict(
 termite_control=[('Are termites and white ants the same?','White ant is an informal name commonly used for termites. However, termites are not true ants and belong to a different insect order.'),('Can I treat termites myself?','A shop spray kills only the ones you can see. The nest is usually in the soil, so new ones keep coming. The soil and the entry points need treatment.'),('When is the best time for termite treatment?','Before the floor is laid, if you are building. In a finished house, as soon as you see mud tubes, hollow wood or dropped wings.')],
 cockroaches=[('What is gel treatment?','Small dots of bait are placed in cracks, hinges and corners. Cockroaches eat it and carry it back to where they hide. There is no spray over your shelves.'),('Do I have to empty my kitchen?','Usually not for gel. Keep food covered and clear the space under the sink. We tell you before the visit if anything more is needed.'),('Why do they come back after I spray?','A spray kills the ones it touches. The eggs and the ones behind the cupboard are still there.')],
 rats=[('How do rats get into a house?','Through gaps around pipes, drains, broken vents and under doors. A young rat can pass through a hole about 2 cm wide, and a mouse through a much smaller one.'),('Are rats dangerous?','They can spread disease through droppings and urine, spoil food and chew electrical wires, which can start a fire.'),('I saw only one. Is that a problem?','Often there are more. Rats hide well and breed quickly, so it is worth checking early.')],
 bed_bugs=[('How do I know it is bed bugs?','Look for small dark spots on the sheet and mattress seams, and for small brown insects about the size of an apple seed. Itchy bites in a line are another sign.'),('Should I throw away my mattress?','Not always. Ask us first. Moving an infested mattress can spread them to other rooms.'),('Will I need a second visit?','You may. It depends on how severe the infestation is, the life stage of the insects and the treatment method. The technician will recommend the follow-up schedule after inspection.')],
 mosquitoes=[('Where do mosquitoes breed?','In still water. Coolers, buckets, flower pots, old tyres, blocked drains and open tanks are the usual places.'),('Is fogging enough?','No. Fogging kills flying mosquitoes for a short time. Removing or treating the water stops the next ones.'),('Which mosquito spreads dengue?','The Aedes mosquito. It bites mostly in the daytime and breeds in clean, still water around the house.')],
 house_fly=[('Why do I have so many flies?','Something nearby is feeding them or giving them a place to lay eggs, such as a bin, a drain or animal waste.'),('Are flies harmful?','Yes. They walk on waste and then on food, and can carry germs that cause food poisoning and diarrhoea.'),('How can I keep flies out?','Cover bins and food, clean drains and fit screens on doors and windows.')],
 wood_borer=[('What is the powder under my furniture?','It is usually wood dust pushed out by borer larvae, the young of a small beetle, feeding inside the wood.'),('Is a wood borer the same as a termite?','No. Borers leave small round holes and dry powder. Termites leave mud and hollow wood. The treatment is different.'),('Are silverfish harmful?','They do not bite or spread disease. They damage books, clothes, wallpaper and stored food.')],
 honey_bee=[('Can I remove a bee nest myself?','Please do not. Disturbed bees can sting in large numbers. Keep away and call someone trained.'),('Will you kill the bees?','Relocation comes first, wherever it is practical. Bees are important for our food.'),('Will the bees come back?','They can return to the same spot if wax or smell is left behind. Cleaning and closing the place helps prevent it.')],
 pigeons_birds=[('Does pigeon netting harm the birds?','No. A net fitted tightly only closes the space. The birds go somewhere else.'),('Are pigeon droppings harmful?','Dry droppings can carry germs that affect the lungs, so do not sweep them dry. Wet them first and wear a mask.'),('Net or spikes: which do I need?','Nets suit balconies, ducts and open shafts. Spikes suit narrow ledges and pipes. We can tell you after seeing the place.')],
 ants=[('Why do ants keep coming to my kitchen?','One ant finds food and leaves a scent for the others to follow. Clean the line with soap water and cover sweet food.'),('Is it better to spray or use bait?','Bait usually works better, because the ants carry it to the nest. Spray kills only the ants you see.'),('Are ants harmful?','Most are only a nuisance, but they can carry germs on to food, and some ants bite or sting.')])
KW = dict(termite_control='termite treatment', cockroaches='cockroach control', rats='rat control', bed_bugs='bed bug treatment', mosquitoes='mosquito control', house_fly='fly control', wood_borer='wood borer treatment', honey_bee='honey bee removal', pigeons_birds='bird control', ants='ant control')
DO = dict(ants='search drop lock', termite_control='build drill plug', cockroaches='search lock drop', rats='search lock shield', bed_bugs='search spray repeat', mosquitoes='drop build wind', house_fly='search bin spray', wood_borer='drop box sun', honey_bee='eye shield lock', pigeons_birds='grid spikes drop')
P = [
 dict(f='termite_control', n='Anti-termite treatment', short='Termites', img='termites', x=72, fx='eat', tone='#2b1208', btn='Treat the wood',
  h='By the time you see them, the wood is hollow', i='People call them white ants, but termites are not ants. They eat timber from the inside and leave only a thin shell. A gap of 0.5 mm is enough to let them into a building.',
  t='They eat wood from the inside out', signs=['Mud tubes running up a wall','Wood that sounds hollow when you tap it','Winged insects coming out of the soil','Dropped wings near windows and doors'],
  do=[('Pre-construction','For new buildings, we treat the soil under and around the foundation during construction, to the Indian standard IS 6313 Part II.'),('Post-construction','For finished buildings, we drill 12 mm holes along floor and wall joints about 300 mm apart and pump in the treatment, to the Indian standard IS 6313 Part III.'),('Woodwork and wiring','Infested frames and fixtures are drilled at 6 mm and treated. Near electrical points we use only a product approved for that use, with the supply switched off first.')],
  dh='How they get in', d=['Through cracks in masonry, expansion joints, plumbing openings, electrical conduits, AC points and lifts. Damp wood, pipe leaks and buried construction waste keep them going.','If you find any sign, treat it soon. They do not stop, and carpets, cupboards, cables, photo albums and even currency notes are all food.']),
 dict(f='cockroaches', n='Cockroach management', short='Cockroaches', img='cockroach', x=50, fx='gel', tone='#e9e8e6', light=1, btn='Start again',
  h='Spray hits the ones you see. Gel reaches the rest.', i='Cockroaches carry bait back to the cracks where the others hide. Place a dot and watch how it works.',
  t='Gel bait that reaches the hiding place', signs=['One running when the light comes on','Cast skins and droppings in cupboards','A stale, unpleasant smell','Egg cases behind appliances'],
  do=[('Identify','German cockroaches live in kitchens and bathrooms, American ones in sewers and basements. Each needs a different plan.'),('Block and clean','We close the cracks and gaps they use, and show you which food and water sources to remove.'),('Gel, and more if needed','Gel goes into cracks and hinges, where they feed. Where appropriate, targeted residual treatments may be used alongside gel baiting, sanitation and exclusion measures, depending on the infestation and approved product label.')],
  dh='Why they matter', d=['Cockroaches walk across drains and then across your food. They can spread food poisoning and trigger asthma and allergies, especially in children.','Gel works twice: on the cockroach that eats it, and on the others that feed on it later in the nest.']),
 dict(f='rats', n='Rodent management', short='Rats and mice', img='rat', scene='business', x=45, fx='cctv', tone='#12170f', btn='Turn on the light',
  h='Your office at 2.47 am', i='You rarely see a rat unless the problem is already severe. They spoil far more food than they eat, and gnaw through almost anything to reach it.',
  t='Rarely seen until the problem is severe', signs=['Droppings near food, in drawers or under the sink','Shredded paper, fabric or dried plants','Chewed packets and holes in walls','Stale smells from hidden corners'],
  do=[('Inspect','We find the runs, the nests and every hole they use.'),('Seal','Openings inside and outside the building are closed, so new ones cannot follow.'),('Clear','We remove the infestation and the nesting sites, then check again.')],
  dh='What you can do tonight', d=['Keep kitchen waste in bins with tight lids. Put grain and pet food in sealed containers. Do not leave water standing.','Stop feeding birds and dogs outside while the treatment is on. It feeds the rats too.']),
 dict(f='bed_bugs', n='Bed bug management', short='Bed bugs', img='bedbug', x=47, fx='sheet', tone='#3b2205', btn='',
  h='They eat while you sleep', i='Bed bugs hide in mattress seams, bed frames and wall cracks, and come out in the dark. They can live up to a year without feeding, so waiting does not work.',
  t='They can wait a year for a meal', signs=['Small itchy bumps on the face, neck, hands or arms','White eggs stuck in cracks and furniture','Bites that only show up days later','Dark spots on sheets and seams'],
  do=[('Inspect','Every seam, joint and crack near the bed, then the rest of the room.'),('Treat','Vacuuming, hot washing and sealing cracks, combined with a targeted treatment where it is needed.'),('Follow up','Follow-up visits may be needed, because eggs can hatch after the first treatment. The technician recommends the schedule after inspection.')],
  dh='They travel with you', d=['Bed bugs move in luggage, second-hand furniture and clothes. Hotels, hostels, hospitals and cinemas all carry the risk, and a clean home gives no protection.','Do not move to another room to sleep. They follow, and then you have two rooms to treat.']),
 dict(f='mosquitoes', n='Mosquito management', short='Mosquitoes', img='mosquito', x=60, fx='fog', tone='#3d4508', btn='Start again',
  h='One inch of still water is all they need', i='Aedes carries dengue, Anopheles malaria and Culex filariasis. Control means the water, the walls and the air, not only the one that bit you.',
  t='Dengue and malaria start in still water', signs=['Water standing in drains, tanks, buckets or tyres','Bites in the daytime as well as the evening','Mosquitoes resting on dark walls and curtains','Small wriggling larvae in stored water'],
  do=[('Larvae','Treatment of drains, sumps and any water that cannot be emptied.'),('Walls','A long-lasting spray on the walls where mosquitoes rest.'),('Air','Fogging to bring the numbers down quickly across a site or street.')],
  dh='What you can do this week', d=['Empty and scrub coolers, buckets, flower pots and trays once a week. Cover tanks and clear blocked drains and gutters.','Fit screens on windows. Fogging lowers the numbers for a short time; removing the water is what keeps them down.']),
 dict(f='house_fly', n='Fly management', short='Flies', img='fly', x=62, fx='hex', tone='#0c3206', btn='',
  h='It saw you coming', i='House flies move between waste and food all day, and carry disease from one to the other. Chasing them is pointless. Removing where they breed is not.',
  t='From the bin to your plate', signs=['Flies gathering around bins, drains or food','Numbers that rise within days','Small dark spots on walls and lights','Maggots in waste or drains'],
  do=[('Find the source','Bins, drains and waste areas where they lay eggs.'),('Remove it','We treat or clear every breeding place first.'),('Deal with the adults','Fly bait, traps or a long-lasting spray, chosen for the type of fly.')],
  dh='For kitchens and restaurants', d=['One fly on a table can cost you a customer. Clean drains, covered bins and screened doors do half the work.','Different flies need different control, so we identify them before we treat.']),
 dict(f='wood_borer', n='Wood borer & silverfish', short='Wood borer and silverfish', img='borer', x=52, fx='powder', tone='#4a2f1c', btn='Treat the wood', second=('silverfish','Silverfish eat paper, glue, linen and stored food. They are fast, shy and love damp.'),
  h='That dust under the cupboard is the cupboard', i='Borer larvae live inside timber for years, cutting tunnels until it turns to powder. Often the first sign appears a few years after new furniture is fitted.',
  t='Furniture turning to powder', signs=['Yellowish powder falling from furniture','Small round holes in wood','Pepper-like specks near books and clothes','Irregular holes in paper or fabric'],
  do=[('Spot treatment','Treatment applied directly to the affected wood by a trained technician.'),('Isolate','Badly infested pieces are moved out before the rest of the house is affected.'),('Dry it out','Damp, unventilated spaces attract both pests. We show you where to fix them.')],
  dh='Silverfish are quieter', d=['They grow to 12 to 19 mm and hide in dark, damp places such as bathrooms, lofts and stored boxes. You may not know how many there are for a long time.','They eat starches and sugars: book glue, linen, silk, even food in unopened packets.']),
 dict(f='honey_bee', n='Honey bee management', short='Honey bees', img='bee', x=62, fx='swarm', tone='#22417a', btn='Move the nest',
  h='A friend, until it nests in your balcony', i='Bees pollinate the food we eat. We act only when a nest is in a home, an office or a place where people could be stung.',
  t='Relocation first, wherever it is practical', signs=['A nest on a ledge, duct, tree or balcony','Bees using one small opening in a wall','A steady hum behind a panel or ceiling','A swarm resting on a branch or railing'],
  do=[('Assess','We look at the nest, the height and who is nearby before we touch anything.'),('Relocate first','Where it is practical, the colony is moved alive by an authorised bee handler. Removal is the last resort.'),('Seal','Any opening of a quarter inch or more is closed with mesh or sealant so they do not return.')],
  dh='Until we arrive', d=['Keep children and pets indoors and close the windows near the nest. Do not throw water, smoke or stones at it.','If someone is stung many times, or has trouble breathing after a sting, call 108 at once.']),
 dict(f='pigeons_birds', n='Bird management', short='Pigeons and birds', img='pigeon', x=62, fx='net', tone='#26243f', btn='Lift the net',
  h='They remember your ledge', i='Pigeon droppings eat into walls, and nests block gutters and drains. The lasting answer is to close the space to them.',
  t='Netting that keeps ledges clean', signs=['Droppings on ledges, cars and AC units','Nests in ducts, shafts or balconies','Blocked gutters and drains','Feathers and nesting twigs near AC units'],
  do=[('Netting','Strong netting across balconies, shafts and open areas.'),('Spikes and covers','Anti-nesting spikes on ledges, and covers for chimney pots and ducts.'),('Gel','Bird-proofing gel where a net would spoil the look of the building.')],
  dh='Cleaning alone does not work', d=['Birds return to the place where they have nested before. Once the ledge is cleaned it has to be closed, or the problem starts again.','Remove the food as well. Open grain, rice and waste bring them back.']),
 dict(f='ants', n='Ant management', short='Ants', img='ants', x=50, fx='trail', tone='#2c1f14', btn='Treat the nest',
  h='You see the line. The nest is somewhere else.', i='Ants follow a scent trail from food to nest. We follow it the other way, and treat the colony instead of the few you can see.',
  t='We follow the trail back to the nest', signs=['A steady line to food or water','Ants appearing from skirting, tiles or sockets','Small heaps of fine soil along a wall','Winged ants indoors after rain'],
  do=[('Trace','We identify the ant and follow the trail to where it enters.'),('Treat the colony','Bait is carried back to the nest, so it reaches the ants you never see.'),('Seal','Cracks near doors, windows and pipes are closed.')],
  dh='Why spraying fails', d=['Spraying the line kills a few and can scatter the rest into new nests.','Until we come, wipe the entry point with detergent to remove the scent trail, and keep sugar and cooked food covered.']),
]
W = [
 dict(f='residential', k='Residential pest control in Hyderabad', btn='Protect this home', n='Residential', img='homes', x=72, tone='#4a3112', h='Every home has more doors than you think', i='Flats, villas, duplexes and independent houses. A clean home attracts them too.',
  mix={'roach': 7, 'ant': 22, 'mosquito': 5, 'fly': 3}, msg='This is what wants to live with you',
  lh='We look after', li=['Flats, apartments and gated communities','Villas and duplexes','Independent houses','Homes under construction']),
 dict(f='commercial', k='Commercial pest control in Hyderabad', btn='Protect this business', n='Commercial', img='business', x=45, tone='#2e1a05', h='Protect your business, reputation and customers', i='One pest in front of a customer can damage a reputation you spent years building. We plan visits around your working hours.',
  mix={'fly': 9, 'roach': 6, 'rat': 1, 'mosquito': 3}, msg='One of these on a table is enough',
  lh='We work with', li=['Banks and financial institutions','Hotels and restaurants','Corporate and government offices','Automobile showrooms','Hospitals and clinics','Schools and colleges','Shops and department stores']),
 dict(f='industrial', k='Industrial pest control in Hyderabad', btn='Protect this plant', n='Industrial', img='industry', x=55, tone='#171f3d', h='Integrated pest management for industrial facilities', i='Inspection, exclusion, monitoring and treatment for factories and warehouses, with a written record of every visit.',
  mix={'rat': 2, 'roach': 6, 'ant': 20, 'fly': 4}, msg='Stock and raw materials feed them',
  lh='We work with', li=['Manufacturing industries','Food and beverage processing','Warehouses and logistics','Construction projects','Pharmaceutical facilities']),
]
CALL = [('Free consultation','We listen, then inspect.')]

def shell(f, title, desc, body, cur='', js='fx.js', tone='#111110', preload=''):
    nav = [('services','Services'),('residential','Residential'),('commercial','Commercial'),('industrial','Industrial'),('pharma','Pharma'),('amc','AMC'),('about','About us'),('contact_us','Contact')]
    mk = lambda a,b: f'<a href="{a}.html"' + (' aria-current="page"' if a == cur else '') + f'>{b}</a>'
    top = f'<header class="top"><a class="logo" href="index.html">{LOGO}<span>Maxcure<br>Pest Control</span></a><nav aria-label="Main">' + ''.join(mk(*n) for n in nav) + f'<a class="tel" href="tel:{TEL}">{I["call"]}{PHONE}</a><a class="btn quote" href="contact_us.html#ask">Get a quote</a><a class="dash" href="dashboard.php">Dashboard</a></nav><details class="menu"><summary>Menu</summary><ul>' + ''.join(f'<li>{mk(*n)}</li>' for n in nav) + '<li><a href="dashboard.php">Dashboard</a></li></ul></details></header>'
    sv = ''.join(f'<a href="{p["f"]}.html">{p["n"].replace("&","&amp;")}</a><br>' for p in P)
    biz = {"@type":"LocalBusiness","@id":BASE+"#business","name":"Maxcure Pest Control","description":"Licensed pest control company in Hyderabad for homes, businesses, pharmaceutical facilities and industries.","url":BASE,"image":BASE+"img/cockroach.webp","foundingDate":"2017","areaServed":{"@type":"City","name":"Hyderabad"},"telephone":TEL,"email":MAIL,"founder":{"@type":"Person","name":"Ganapati Reddy Koteru","jobTitle":"Managing Partner"},"address":{"@type":"PostalAddress","streetAddress":ADDR+", Nizampet","addressLocality":"Hyderabad","addressRegion":"Telangana","postalCode":"500090","addressCountry":"IN"},"hasOfferCatalog":{"@type":"OfferCatalog","name":"Pest control services","itemListElement":[{"@type":"Offer","itemOffered":{"@type":"Service","name":SEO[p["f"]][0].split(" | ")[0],"url":BASE+p["f"]+".html"}} for p in P]}}
    graph = [biz]
    if f in SEO: graph.append({"@type":"Service","name":SEO[f][0].split(" | ")[0],"description":SEO[f][1],"url":BASE+f+".html","areaServed":"Hyderabad","provider":{"@id":BASE+"#business"}})
    if f == 'contact_us' or f in ASK: graph.append({"@type":"FAQPage","mainEntity":[{"@type":"Question","name":q,"acceptedAnswer":{"@type":"Answer","text":a}} for q,a in (ASK.get(f) or QA)]})
    ld = json.dumps({"@context":"https://schema.org","@graph":graph}, ensure_ascii=False)
    html = f'''<!DOCTYPE html>
<html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{title}</title><meta name="description" content="{desc}">
{'<meta name="robots" content="noindex">' if DEMO else f'<link rel="canonical" href="{BASE}{"" if f=="index" else f+".html"}">'}
<meta property="og:title" content="{title}"><meta property="og:description" content="{desc}"><meta property="og:type" content="website"><meta property="og:image" content="{'https://lvudum.com/nivaar/' if DEMO else BASE}img/cockroach.webp">
<meta name="theme-color" content="{tone}">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..700&display=swap">
<link rel="stylesheet" href="style.css">{preload}
<script type="application/ld+json">{ld}</script></head>
<body style="--tone:{tone}">
{body.replace('@TOP@', top)}
<footer><div><b>Maxcure Pest Control</b><br>Science. Safety. Protection.<br>Established 2017<br><br>{ADDR},<br>Nizampet, Hyderabad 500090<br><a href="tel:{TEL}">{PHONE}</a><br><a href="mailto:{MAIL}">{MAIL}</a></div><div class="sv">{sv}</div><div>{''.join(f'<a href="{a}.html">{b}</a><br>' for a,b in nav)}<a href="privacy.html">Privacy</a><br><a href="dashboard.php">Dashboard</a></div></footer>
<div class="bar"><a class="btn" href="tel:{TEL}">{I["call"]}Call now</a><a class="btn w" {WA}>{I["wa"]}WhatsApp</a></div>
<script src="{js}" defer></script>
</body></html>'''
    (OUT / f'{f}.html').write_text(html)

e = lambda s: s.replace('&', '&amp;')
def tile(p): return f'<a href="{p["f"]}.html"><img src="img/{p["img"]}.webp" alt="" loading="lazy" style="object-position:{p["x"]}% 50%"><div><h3>{e(p["n"])}</h3><p>{p.get("t") or ""}</p></div></a>'
CTA = f'<section class="band call"><div><h2>Schedule a professional pest inspection</h2><p>The first consultation is free.</p></div><div><a class="btn k" {WA}>{I["wa"]}WhatsApp us</a><a class="btn w" href="tel:{TEL}">{I["call"]}Call {PHONE}</a></div></section>'
def CERT(btn=True): return '<section class="band proof"><div><h2>Trained by the Government of India’s plant health institute</h2><p>Managing partner Ganapati Reddy Koteru completed the certificate course in Urban Integrated Pest Management at the National Institute of Plant Health Management (NIPHM), Hyderabad, in September 2014.</p><p>This is a training certificate. The company’s pest control licence is separate.</p>' + ('<a class="btn k" href="about.html">See our credentials</a>' if btn else '') + '</div><div class="tilt"><figure><img src="img/certificate.webp" alt="Certificate in Urban Integrated Pest Management, National Institute of Plant Health Management" width="948" height="638" style="height:auto" loading="lazy"></figure></div></section>'
def opening(d, fx, extra='', ctl=''):
    cls = 'open light' if d.get('light') else 'open'
    return f'''<section class="{cls}">@TOP@</section>
<section class="stage" data-fx="{fx}" data-x="{d['x']}" {extra} aria-label="Interactive picture"><img src="img/{d.get('scene',d['img'])}.webp" alt="" style="object-position:{d['x']}% 50%">{ctl}<div class="ctl"><span aria-live="polite">{e(d['n'])}</span>{f'<button type="button">{d["btn"]}</button>' if d.get('btn') else ''}</div></section>
<section class="{cls}"><div class="ttl"><h1>{f'<small>{d.get("k") or SEO[d["f"]][0].split(" | ")[0]}</small> ' if d.get('do') or d.get('k') else ''}{d['h']}</h1><p>{d['i']}</p></div></section>'''

FACTS = f'<section class="facts"><ul><li>{I["shield"]}<b>Licensed company</b><span>Licence No. {LICENCE}</span></li><li>{I["clock"]}<b>Established 2017</b><span>Based in Hyderabad</span></li><li>{I["people"]}<b>Qualified management</b><span>Managing partner, M.Sc. Organic Chemistry</span></li><li>{I["eye"]}<b>NIPHM-trained leadership</b><span>Urban Integrated Pest Management</span></li></ul></section>'
NAMES = f'<section class="band"><div class="head"><h2>Organisations we serve</h2></div><ul class="names">{"".join(f"<li>{c}</li>" for c in CLIENTS)}</ul></section>' if CLIENTS else ''
WHY = '<section class="band do"><h2>Why choose Maxcure</h2><ol>' + ''.join(f'<li>{I[i]}<h3>{a}</h3><p>{b}</p></li>' for i,a,b in [('people','Scientifically qualified','A management team with expertise in organic chemistry, pharmaceutical research, business administration and operations.'),('search','Integrated pest management','This means we find the cause and block it first, and use chemicals only where they are needed.'),('box','Documented work','We record what we found, what we did and what needs attention.')]) + '</ol></section>'
def FORM(h, p, intro=''): return f'''<section class="band cols"><div><h2>{h}</h2><p class="lead">{p}</p>{intro}</div>
<form id="ask" action="enquiry.php" method="post" data-to="{MAIL}"><div class="two"><p><label for="name">Name</label><input id="name" name="name" required maxlength="80" autocomplete="name"></p><p><label for="phone">Mobile or WhatsApp number</label><input id="phone" name="phone" type="tel" required maxlength="20" autocomplete="tel" inputmode="tel" pattern="[0-9+ ]{{8,}}" title="Enter a phone number"></p></div>
<div class="two"><p><label for="place">Property type</label><select id="place" name="place"><option>Residential</option><option>Commercial</option><option>Industrial</option><option>Pharmaceutical</option><option>Under construction</option></select></p><p><label for="pest">Service</label><select id="pest" name="pest"><option>Not sure</option><option>Annual maintenance contract</option>{''.join(f'<option>{e(x["n"])}</option>' for x in P)}</select></p></div>
<p><label for="area">Location or area</label><input id="area" name="area" required maxlength="80" autocomplete="address-level3"></p>
<p><label for="msg">Describe the problem (optional)</label><textarea id="msg" name="msg" rows="4" maxlength="1500"></textarea></p>
<p hidden><input name="mx_ref" tabindex="-1" autocomplete="off"></p>
<button class="btn">Submit service request</button><p class="note">We use these details only to reply to you. <a href="privacy.html">Privacy</a></p>
<div id="sent" hidden tabindex="-1" role="status"></div></form></section>'''

# home
shell('index', 'Pest control services in Hyderabad | Maxcure Pest Control', f'Licensed pest control in Hyderabad for homes, businesses, pharma and industry: termites, cockroaches, rats, bed bugs, mosquitoes and more. Call {PHONE}.',
 f'''<section id="hero">@CV@@TOP@<div class="say"><h1 id="head">Professional pest management. Lasting protection.</h1><p id="sub">Scientific pest control for homes, businesses, pharma and industry in Hyderabad. We find the cause, treat it, and help keep pests out.</p><div class="acts"><a class="btn" href="#ask">Request a quote</a><a class="btn w" href="tel:{TEL}">{I["call"]}{PHONE}</a></div></div>
<div class="ctl"><span id="found" role="status">Move the torch across the floor</span><button id="sw" type="button" aria-pressed="false"><i></i><b>Turn on the light</b></button></div></section>
<main>{FACTS}<section class="band"><div class="head"><h2>Our pest management services</h2><p>Maxcure is a licensed pest control company in Hyderabad. We provide home, commercial and industrial pest control, from general pest control to termite treatment. Identify your pest problem below.</p></div><div class="tiles">{''.join(map(tile,P))}</div></section>
<section class="band" style="padding-top:0"><div class="head"><h2>Industries and sectors we serve</h2></div><div class="tiles places">{''.join(tile(dict(w,t=w['li'][0]+', '+w['li'][1].lower()+' and more')) for w in W)}</div>
<div class="duo"><a href="pharma.html">{I['shield']}<h3>Pharmaceutical facilities</h3><p>Risk-based programmes with mapped devices, trend records and audit-support documents.</p></a><a href="amc.html">{I['repeat']}<h3>Annual maintenance contracts</h3><p>Scheduled visits through the year for homes, businesses and industry.</p></a></div></section>
{WHY}{NAMES}{CERT()}{FORM('Request a pest control service','Tell us what you have seen. We will call you to understand the problem and fix a time.')}</main>'''.replace('@CV@','<canvas aria-hidden="true"></canvas>'), js='home.js', tone='#0b0a09')
h = (OUT/'index.html'); h.write_text(h.read_text().replace('<script src="home.js" defer></script>','<script src="roach.js" defer></script><script src="home.js" defer></script><script src="fx.js" defer></script>'))

# services
shell('services', 'Pest management services in Hyderabad | Maxcure', 'Termite, cockroach, rodent, bed bug, mosquito, fly, ant, wood borer, honey bee and bird management in Hyderabad.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Our pest management services</h1><p>Pest control services in Hyderabad for homes, offices, restaurants, hospitals and factories. Open one to see it up close.</p></div><div class="strips">{''.join(map(tile,P))}</div></section>
<main><section class="band cols"><div><h2>We start with the cause, not the spray</h2></div><div class="more"><p>We look for the way in, the water, the food and the hiding place. Sealing and cleaning come first. Treatment comes next, chosen for the pest. Then we record the work, check again and tell you what we found.</p><p>Also ask us about general pest control, spiders, fleas, stored product pests, moths, carpet beetles and wasps.</p><h3 style="margin-top:32px">Seen a snake?</h3><p style="margin-top:8px">Keep people and pets away and do not try to catch it. Snakes must be handled by an authorised rescuer or the forest department. We can help afterwards, by sealing gaps and clearing the rodents that attract them.</p></div></section>{CERT()}{CTA}</main>''', cur='services')

# one page per pest
for k,p in enumerate(P):
    n = P[(k+1) % len(P)]
    extra = '<div class="sheet"></div><div class="pull" aria-hidden="true"><svg width="26" height="16" viewBox="0 0 26 16"><path d="M8 1 1 8l7 7M18 1l7 7-7 7" fill="none" stroke="#111110" stroke-width="2.5"/></svg></div><input class="grab" type="range" min="4" max="96" value="96" aria-label="Pull back the sheet">' if p['fx']=='sheet' else ''
    second = f'<figure><img class="pair" src="img/{p["second"][0]}.webp" alt="{p["second"][0]}" loading="lazy"><p style="margin-top:16px">{p["second"][1]}</p></figure>' if p.get('second') else f'<img class="pair" src="img/{p["img"]}.webp" alt="{e(p["short"])}: {SEO[p["f"]][0].split(" | ")[0].lower().replace("hyderabad","Hyderabad")}" loading="lazy" style="object-position:{p["x"]}% 50%">'
    shell(p['f'], SEO[p['f']][0] + ' | Maxcure', SEO[p['f']][1],
     f'''{opening(p,p['fx'],'',extra)}
<main><section class="band cols"><h2>Signs to look for</h2><ul class="signs" style="margin-top:0">{''.join(f'<li>{I["warn"]}<span>{s}</span></li>' for s in p['signs'])}</ul></section>
<section class="band do"><h2>How our {KW[p['f']]} works</h2><p class="lead">{SEO[p['f']][1]}</p><ol>{''.join(f'<li>{I[ic]}<h3>{a}</h3><p>{b}</p></li>' for (a,b),ic in zip(p['do'],DO[p['f']].split()))}</ol></section>
<section class="band cols"><div class="more"><h2>{p['dh']}</h2>{''.join(f'<p>{x}</p>' for x in p['d'])}<p style="margin-top:30px"><a class="btn" {WA}>{I['wa']}WhatsApp us about this</a></p></div>{second}</section>
<section class="band do cols"><h2>Simple questions about {p['short'].lower()}</h2><div class="qa">{''.join(f'<details{" open" if n==0 else ""}><summary>{q}</summary><p>{a}</p></details>' for n,(q,a) in enumerate(ASK[p['f']]))}</div></section>
<a class="next" href="{n['f']}.html"><img src="img/{n['img']}.webp" alt="" loading="lazy" style="object-position:{n['x']}% 50%"><div><p>Next</p><h2>{e(n['n'])}</h2></div></a></main>''', cur='services', tone=p['tone'])

NOTE = ['<section class="band cols"><h2>Children, pets and treatment day</h2><div class="more"><p>Tell us before the visit about babies, pregnancy, asthma, pets and fish tanks, so the treatment is planned around them.</p><p>Before we start, we explain which product we will use, what to cover or move, and how long to stay out of the room. Ask for the product label if you want to read it.</p></div></section>',
 '<section class="band cols"><h2>Planned, recorded, repeated</h2><div class="more"><p>Most businesses need regular visits, not one treatment. An annual contract sets the visit schedule, the areas covered and the report you receive.</p><p style="margin-top:30px"><a class="btn k" href="amc.html">See annual contracts</a></p></div></section>',
 '<section class="band cols"><h2>Pharmaceutical facility?</h2><div class="more"><p>Pharma sites need mapped devices, approved chemicals and records that stand up to questions. We have a separate programme for them.</p><p style="margin-top:30px"><a class="btn k" href="pharma.html">See the pharma programme</a></p></div></section>']
# one page per kind of place
for k,w in enumerate(W):
    n = W[(k+1) % 3]
    shell(w['f'], f'{w["n"]} pest control services in Hyderabad | Maxcure', w['i'],
     f'''{opening(w,'glass',"data-on='"+w['btn']+"' data-msg='"+w['msg']+"' data-mix='"+json.dumps(w['mix'])+"'")}
<main><section class="band cols"><h2>{w['lh']}</h2><ul class="sect">{''.join(f'<li>{x}</li>' for x in w['li'])}</ul></section>
<section class="band do"><h2>How it works</h2><ol><li>{I['search']}<h3>Inspect</h3><p>We find the entry points, the water, the food and the hiding places.</p></li><li>{I['lock']}<h3>Block, then treat</h3><p>Sealing, cleaning and other non-chemical steps first. Then the right treatment for the pest.</p></li><li>{I['eye']}<h3>Monitor</h3><p>We record what we did, keep checking, and tell you what we find.</p></li></ol></section>
{NOTE[k]}<section class="band"><div class="head"><h2>Common pests</h2></div><div class="tiles">{''.join(tile(P[i]) for i in ([0,3,1],[1,5,2],[2,8,4])[k])}</div></section>{CTA}
<a class="next" href="{n['f']}.html"><img src="img/{n['img']}.webp" alt="" loading="lazy" style="object-position:{n['x']}% 50%"><div><p>Next</p><h2>{n['n']}</h2></div></a></main>''', cur=w['f'], tone=w['tone'])

# pharmaceutical facilities
PH=[('Site risk assessment','Pest risk assessment report','Where pests could enter, and how serious each risk is'),('Rodent monitoring','Rodent station layout','A map of every rat and mouse station'),('Flying insect monitoring','Insect catch analysis','Which insects were caught, and where'),('Scheduled inspections','Service visit reports','What we checked and did on each visit'),('Pest activity monitoring','Monthly trend analysis','Whether activity is going up or down'),('Chemical management','Safety data sheets and approved chemical list','What is used, and how to handle it safely'),('Corrective actions','CAPA records','What went wrong, how it was fixed, and how to prevent it'),('Audit support','SOPs and registers','Written work steps and signed records'),('Technician training','Training records','Who was trained, and when'),('Device identification','Monitoring device master list','One list of every numbered trap')]
shell('pharma','Pharmaceutical pest management services in Hyderabad | Maxcure','Risk-based integrated pest management for pharmaceutical facilities, with mapped devices, trend analysis and audit-support documents.',
 f'''{opening(dict(img='industry',x=50,n='Monitoring plan',k='Pharmaceutical pest control in Hyderabad',h='Integrated pest management for pharmaceutical facilities',i='Structured, risk-based programmes that support hygiene, contamination control and audit readiness. Our leadership comes from pharmaceutical research.'),'plan')}
<main><section class="band cols"><div><h2>What we do, and the record you get</h2><p class="lead">The scope is agreed with your QA team for each site.</p></div><ul class="svc">{''.join(f'<li><h3>{a}</h3><p><b>Record:</b> {b}</p><p>{c}</p></li>' for a,b,c in PH)}</ul></section>
<section class="band do"><h2>How we work on a GMP site</h2><p class="lead">GMP means Good Manufacturing Practice, the quality rules for making medicines.</p><ol><li>{I['search']}<h3>Assess and map</h3><p>We assess the risk area by area and mark every device on your layout with its own number.</p></li><li>{I['shield']}<h3>Prevent first</h3><p>Sealing, hygiene and monitoring come before chemicals. Only products your site has approved are used.</p></li><li>{I['eye']}<h3>Record and review</h3><p>Each visit is recorded. Trends are reviewed with you, and corrective actions are followed to closure.</p></li></ol></section>
<section class="band cols"><h2>What we do not claim</h2><div class="more"><p>Pest control records support your audit. They do not replace your own GMP responsibilities, and no contractor can guarantee an audit result.</p></div></section>{CTA}</main>''', cur='pharma', tone='#10233a')

# annual contracts
AMC=[('home','Residential','Scheduled pest management for houses, flats and gated communities.'),('build','Commercial','Offices, banks, showrooms, hotels and restaurants, with visits outside busy hours.'),('factory','Industrial','Risk-based monitoring and preventive treatment for plants and warehouses.'),('shield','Pharmaceutical','Structured monitoring with audit-support documents.')]
shell('amc','Annual pest control maintenance contracts in Hyderabad | Maxcure','Annual maintenance contracts for homes, businesses, industry and pharmaceutical facilities in Hyderabad.',
 f'''<section class="open">@TOP@<div class="ttl"><h1><small>Annual pest control contracts (AMC) in Hyderabad</small> Annual maintenance contracts</h1><p>Pests come back with the seasons. A contract puts the visits on a calendar, so problems are found while they are small.</p></div>
<div class="cards">{''.join(f'<a href="contact_us.html#ask">{I[k]}<h2>{t}</h2><p>{d}</p><b>Request a quote</b></a>' for k,t,d in AMC)}</div></section>
<main><section class="band cols"><div><h2>What your contract sets out</h2><p class="lead">All of it in writing, before you sign.</p></div><ul class="signs" style="margin-top:0">{''.join(f'<li>{I["shield"]}<span>{x}</span></li>' for x in ['How often we visit','The pests and areas covered','The report you get after each visit','What happens if you need us between visits','What is not included','Price, duration and how to end it'])}</ul></section>{WHY}{CTA}</main>''', cur='amc')

# about (also covers the old "why us" and "gallery" pages)
TEAM=[('Ganapati Reddy Koteru','M.Sc. Organic Chemistry, Managing Partner'),('K. Babitha','M.Sc, B.Ed, IT'),('T. Vasudeva Reddy','M.B.A, Marketing'),('T. Vijaya Madhuri','B.Sc, Accounts')]
CRED=[('Company','Maxcure Pest Control'),('Established','2017'),('Pest control licence No.',LICENCE),('GSTIN',GSTIN),('Managing partner','Ganapati Reddy Koteru'),('Managing partner’s qualification','M.Sc. Organic Chemistry'),('Technical training','Urban Integrated Pest Management, NIPHM, Hyderabad')]
shell('about','About Maxcure Pest Control, Hyderabad | Established 2017','Established in 2017, Maxcure is led by a team with expertise in organic chemistry, pharmaceutical research and business administration.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Scientifically driven pest management</h1><p>Established in 2017, Maxcure is a professional pest management company in Hyderabad, serving residential, commercial, pharmaceutical and industrial sites.</p></div></section>
<main><section class="band cols"><img class="pair" src="img/certificate-day.webp" alt="Ganapati Reddy Koteru receiving the NIPHM certificate" loading="lazy"><div class="more"><h2>Our leadership</h2><p>Maxcure is led by a management team with expertise in organic chemistry, pharmaceutical research, business administration and operations. They know what goes into a treatment, and why it matters around your family, your customers and your product.</p><p>We work by inspection, identification, prevention, targeted treatment and monitoring. You may also know us by our earlier name, Safest Pest Control Services.</p></div></section>
<section class="band do cols" id="credentials"><div><h2>Certifications and credentials</h2></div><table class="rec"><tbody>{''.join(f'<tr><th scope="row">{a}</th><td>{b}</td></tr>' for a,b in CRED)}</tbody></table></section>
{CERT(False).replace('band proof','band proof plain')}
<section class="band" style="padding-top:0"><h2>Our management and technical team</h2><ul class="people">{''.join(f'<li><h3>{a}</h3><p>{b}</p></li>' for a,b in TEAM)}</ul></section>{CTA}</main>''', cur='about')

# contact
QA=[('Is it suitable around children and pets?','Tell us about children, pets, pregnancy or asthma before the visit. We plan the treatment around them and explain what to cover and how long to stay out of the room.'),
 ('How much does it cost?','It depends on the pest, the size of the property and how far the problem has spread. We give you a price before any work starts.'),
 ('Do you give a warranty?','Terms depend on the pest and the treatment. Ask for them with your quote, and we will put them in writing.'),
 ('Do you offer annual contracts?','Yes, for homes, businesses, industry and pharmaceutical sites. The contract sets out the visits, the coverage and the reports.'),
 ('Is the consultation really free?','Yes. Tell us what you have seen and we will advise you and arrange an inspection.'),
 ('What should I send you?','A photo of the pest, or of the damage, droppings or wings. Tell us which room it is in and how long you have noticed it.'),
 ('Will one treatment be enough?','It depends on the pest. For bed bugs, follow-up treatment may be necessary depending on the infestation, life-cycle stage and treatment method. Our technician will recommend the appropriate schedule after inspection.'),
 ('Do you treat buildings under construction?','Yes. Anti-termite treatment works best before the floor is laid. We follow IS 6313 Part II for new buildings and Part III for finished ones.'),
 ('Do you work with restaurants, hospitals and factories?','Yes. We look after homes, businesses and industrial sites, including pharma and food processing.'),
 ('What can I do before you arrive?','Cover food, clear the space under sinks and beds, and do not spray anything yourself. Sprays can scatter the pests and make them harder to find.')]
CARDS=[('wa','WhatsApp','Send a photo, get advice',WA,'Open chat'),('call','Call',PHONE,f'href="tel:{TEL}"','Call now'),('mail','Email',MAIL.replace('@','<wbr>@'),f'href="mailto:{MAIL}"','Write an email'),('pin','Visit','Behind Panchayat Office, Nizampet, Hyderabad 500090','href="https://www.google.com/maps/search/?api=1&amp;query=Panchayat+Office+Nizampet+Hyderabad+500090" target="_blank" rel="noopener"','Get directions')]
NEAR = 'Our office is in Nizampet, close to Kukatpally, Pragathi Nagar, Bachupally and Miyapur. Not sure if we come to your area? Call and ask.'
STEPS=f'''<ol class="next3"><li>{I['mail']}<div><h3>You write</h3><p>Name, phone, area and what you have seen.</p></div></li><li>{I['call']}<div><h3>We call</h3><p>To understand the problem and fix a time.</p></div></li><li>{I['search']}<div><h3>We inspect</h3><p>Then explain the treatment and the price before starting.</p></div></li></ol>'''
shell('contact_us','Contact Maxcure Pest Control, Hyderabad',f'Call {PHONE}, WhatsApp or email us for a free pest control consultation in Hyderabad.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Contact our pest management experts</h1><p>Seen a pest, or only the signs of one? The first consultation is free.</p></div>
<div class="cards">{''.join(f'<a {h}>{I[k]}<h2>{t}</h2><p>{d}</p><b>{b}</b></a>' for k,t,d,h,b in CARDS)}</div></section>
<main>{FORM('Request a pest control service','Tell us a little and we will get back to you.',STEPS)}
<section class="band do cols"><h2>Common questions</h2><div class="qa">{''.join(f'<details{" open" if n==0 else ""}><summary>{q}</summary><p>{a}</p></details>' for n,(q,a) in enumerate(QA))}</div></section>
<section class="where"><iframe title="Map of Nizampet, Hyderabad" src="https://www.google.com/maps?q=Panchayat+Office+Nizampet+Hyderabad+500090&amp;z=15&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><div><h2>Find us</h2><p>{ADDR},<br>Nizampet, Hyderabad 500090</p><p>{NEAR}</p><a class="btn" {CARDS[3][3]}>{I['pin']}Get directions</a></div></section></main>''', cur='contact_us')

for old in ('why_us','gallery'):
    (OUT/f'{old}.html').write_text('<!DOCTYPE html><meta charset="utf-8"><title>Maxcure Pest Control</title><meta http-equiv="refresh" content="0;url=about.html"><a href="about.html">About Maxcure</a>')

shell('privacy','Privacy | Maxcure Pest Control','How Maxcure Pest Control uses the details you send.',
 f'''<section class="open">@TOP@<div class="ttl"><h1>Privacy</h1><p>What happens to the details you send us.</p></div></section>
<main><section class="band"><div class="more"><p>When you submit the request form we receive your name, phone number, property type, area and message. We use them to reply to you and to arrange the service. We do not sell them.</p><p>The request is stored on our web hosting account and emailed to us. To see, correct or delete your details, write to <a href="mailto:{MAIL}">{MAIL}</a>.</p><p>This site does not use advertising or tracking cookies. The map on the contact page and the lettering come from Google, which receives your IP address when they load. WhatsApp links open WhatsApp, which has its own privacy policy.</p></div></section></main>''')

if not DEMO:
    pages = sorted(p.name for p in OUT.glob('*.html') if p.stem not in ('why_us','gallery'))
    (OUT/'sitemap.xml').write_text('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' + ''.join(f'<url><loc>{BASE}{"" if p=="index.html" else p}</loc></url>' for p in pages) + '</urlset>')
    (OUT/'robots.txt').write_text(f'User-agent: *\nAllow: /\nSitemap: {BASE}sitemap.xml\n')

# Each page asks for the style and script files by a version number that changes
# whenever the file changes, so visitors never keep an old copy after an update.
import hashlib, re
VER = {n: hashlib.md5((OUT/n).read_bytes()).hexdigest()[:8] for n in ('style.css','fx.js','home.js','roach.js')}
for p in OUT.glob('*.html'):
    p.write_text(re.sub(r'(href|src)="(style\.css|fx\.js|home\.js|roach\.js)"', lambda m: f'{m[1]}="{m[2]}?v={VER[m[2]]}"', p.read_text()))

print(len(list(OUT.glob('*.html'))), 'pages written')
