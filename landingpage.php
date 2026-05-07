<?php
session_start();
if (isset($_SESSION['admno'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NIBS Technical College – Internship & Attachment Portal</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    :root {
      --black:   #0c0c0e;
      --red:     #cc2200;
      --red2:    #e63000;
      --blue:    #1a3a8f;
      --blue2:   #1e4dbf;
      --offwhite:#f5f3f0;
      --muted:   #6b7280;
      --white:   #ffffff;
      --r: 16px;
      --sh: 0 12px 48px rgba(0,0,0,.14);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body { 
    font-family: 'Outfit', sans-serif; 
    background: var(--offwhite); 
    color: var(--black); 
    overflow-x: hidden; 
}
    ::-webkit-scrollbar { 
        width: 5px; 
    }
    ::-webkit-scrollbar-track { 
        background: var(--offwhite); 
    }
    ::-webkit-scrollbar-thumb {
         background: var(--red); border-radius: 4px; 
        }

    /* ── NAVBAR ── */
    nav {
      position:absolute; 
      top: 0; 
      width: 100%; 
      z-index: 2000;
      display: flex; 
      align-items: center; 
      justify-content: space-between;
      padding: 0 5vw; height: 76px;
      background:white;
      backdrop-filter: blur(18px);
      border-bottom: 1px solid rgba(204,34,0,0.28);
    }
    .nav-brand {
         display: flex; 
         align-items: center; 
         gap: 12px; 
         text-decoration: none; 
        }
    .nav-logo-img { 
        height: 80px; 
        width: auto; 
        filter: none;
    }
    
    .nav-login {
      display: inline-flex; 
      align-items: center;
      gap: 8px;
      padding: 10px 30px;
      background: #cc2200;
      color: var(--white); font-weight: 600; 
      font-size: .88rem;
      border: none; border-radius: 20px; cursor: pointer; text-decoration: none;
      letter-spacing: .6px; 
      transition: transform .25s;
    }
    .nav-login:hover {
         transform: translateY(-2px);
    }

    /* ── HERO ── */
    .hero {
         position: relative; 
         margin-top: 76px; 
         height: 92vh; 
         min-height: 580px; 
         overflow: hidden; 
         display: flex; 
         align-items: center; 
        }
    .bg-slide {
         position: absolute; 
         inset: 0; 
         background-size: cover; 
         background-position: center; 
         opacity: 0; 
         transition: 
         opacity 1.3s ease; 
        }
    .bg-slide.active {
         opacity: 1; 
        }
    .bg-slide::after {
         content: ''; position: absolute; 
         inset: 0; 
         background: linear-gradient(110deg, rgba(10,10,14,.92) 0%, rgba(26,58,143,.5) 55%, rgba(204,34,0,.22) 100%); }
    .bg-slide:nth-child(1) { 
        background-image: url('https://images.unsplash.com/photo-1531482615713-2afd69097998?w=1800&q=85'); 
    }
    .bg-slide:nth-child(2) {
         background-image: url('images/back4.jpeg'); 
        }
    .bg-slide:nth-child(3) { 
        background-image: url('images/back3.jpeg'); 
    }

    .hero-content { 
        position: relative; 
        z-index: 10; 
        padding: 0 7vw; 
        max-width: 780px; }
    .hero-content h1 {
      font-family: 'Cormorant Garamond', serif; 
      font-size: 50px;
      font-weight: 800; 
      color: var(--white); 
      line-height: 1.1; 
      margin-bottom: 20px;
      animation: fadeUp .9s .1s ease both;
    }
    .hero-content h2{
        font-family: 'Times New Roman', Times, serif;
        color:#e22e0a;
        font-size: 80px;
    }
    .acc-red  { 
        color:#e22e0a; 
    }
    .acc-blue { 
        color: #4692fc; 
        font-weight: 800;
        font-family:'Cormorant Garamond', serif ;
        font-size:50px ;
    }

    .hero-content p {
      font-size: 1.2rem; 
      color: white; 
      line-height: 1.8;
      max-width: 560px; 
      margin-bottom: 36px;
      animation: fadeUp 1s .2s ease both;
    }
    .hero-cta { 
        display: flex; 
        gap: 16px; 
        flex-wrap: wrap; 
        animation: 
        fadeUp 1s .3s ease both; }
    .btn-red {
      display: inline-flex; 
      align-items: center; 
      gap: 10px;
      padding: 14px 36px; 
      background: linear-gradient(135deg, var(--red), var(--red2));
      color: var(--white); 
      border: none; 
      border-radius: 50px;
      font-weight: 700; 
      font-size: .95rem; 
      cursor: pointer; text-decoration: none;
      transition: transform .25s;
    }
    .btn-red:hover { 
        transform: translateY(-3px); 
    }
    .btn-ghost {
      display: inline-flex;
      align-items: center; 
      gap: 10px;
      padding: 14px 36px; 
      background: rgba(255,255,255,.08);
      border: 1.5px solid rgba(255,255,255,.32); 
      color: var(--white);
      border-radius: 50px; 
      font-weight: 600; 
      font-size: .95rem;
      cursor: pointer; 
      text-decoration: none; 
      transition: background .25s, border-color .25s;
    }
    .btn-ghost:hover {
         background: rgba(255,255,255,.15); 
        border-color: var(--white); 
    }

    .hero-dots { 
        position: absolute; 
        bottom: 38px; 
        left: 7vw; 
        z-index: 20; 
        display: flex; 
        align-items: center; 
        gap: 10px; }
    .hdot {
         width: 30px; 
         height: 4px; 
         border-radius: 2px; 
         background: rgba(255,255,255,.28); 
         cursor: pointer; 
         transition: background .3s, width .35s; 
        }
    .hdot.active { 
        background: var(--red2); 
        width: 56px; 
    }
    .hero-arrows { 
        position: absolute; 
        bottom: 28px; 
        right: 5vw; 
        z-index: 20; 
        display: flex; 
        gap: 10px; }
    .harrow {
      width: 42px;
       height: 42px; 
       border-radius: 50%;
      border: 1.5px solid rgba(255,255,255,.22); 
      background: rgba(255,255,255,.06);
      color: var(--white); 
      font-size: .88rem; 
      cursor: pointer;
      display: grid; 
      place-items: center; 
      transition: background .25s, border-color .25s;
    }
    .harrow:hover {
         background: var(--red); 
         border-color: var(--red); 
        }

    .hero-stats-bar {
      position: absolute; 
      bottom: 0; 
      left: 0; 
      right: 0; 
      z-index: 15;
      display: grid; 
      grid-template-columns: repeat(4,1fr);
      background: rgba(26,58,143,.88); 
      backdrop-filter: blur(12px);
      border-top: 1px solid rgba(255,255,255,.08);
      border-bottom: 4px solid var(--red); 
    }
    .hstat { 
        padding: 18px 28px; 
        border-right: 1px solid rgba(255,255,255,.08); 
    }
    .hstat:last-child { 
        border-right: none; 
    }
    .hstat strong { 
        font-family: 'Cormorant Garamond', serif; 
        font-size: 1.85rem; 
        font-weight: 800; 
        color: var(--white); 
        display: block; 
        line-height: 1; 
    }
    .hstat span { 
        font-size: .72rem; 
        color: rgba(255,255,255,.48); 
        letter-spacing: 1px; 
        text-transform: uppercase; 
    }

    /* ── DIVIDER ── */
    .stripe {
         height: 5px; 
         background: linear-gradient(90deg, var(--red) 0%, var(--blue) 50%, var(--red) 100%); 
         background-size: 200% 100%; 
         animation: stripeAnim 4s linear infinite; }
    @keyframes stripeAnim { 0%{ background-position:0% 0% } 100%{ background-position:200% 0% } }

    /* ── SHARED SECTION ── */
    section { 
        padding: 100px 7vw;
    }
    .sh { 
    font-family: 'Cormorant Garamond', serif; 
    font-size: clamp(2rem, 4vw, 3rem); 
    font-weight: 800; 
    line-height: 1.2; 
    margin-bottom: 14px; 
}
    .ss { 
        font-size: .97rem; 
        color: var(--muted); 
        line-height: 1.75; 
        max-width: 560px; 
    }

    /* ── WHO WE ARE ── */
    #who { 
         background: rgba(26,58,143,.88); 
        position: relative; 
        overflow: hidden; 
        padding-top: 150px;
    }
    #who::before {
      content: 'NIBS'; 
      position: absolute; 
      right: -60px; top: 50%; 
      transform: translateY(-50%);
      font-family: 'Cormorant Garamond', serif; 
      font-size: 20rem; font-weight: 800;
      color: rgba(255,255,255,.025); 
      pointer-events: none; 
      user-select: none; 
      white-space: nowrap;
    }
    #who .pill { background: rgba(255,255,255,.06); }
    #who .pill span { 
      color: white; 
    }
    #who .sh {
       color: var(--white); 
    }
    #who .ss { color:white; 
    }

    .who-grid { 
        display: grid; 
        grid-template-columns: 1.1fr 1fr; 
        gap: 68px; 
        align-items: center; 
        margin-top: 56px; 
    }
    .who-text p {
         color: white; 
        font-size: .97rem; 
        line-height: 1.9; 
        margin-bottom: 16px; 
    }
    .who-cards { 
        display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 14px; 
        margin-top: 32px; 
    }
    .wcard {
      background: rgba(255,255,255,.045); 
      border: 1px solid rgba(255,255,255,.07);
      border-radius: 12px; 
      padding: 20px 18px;
      transition: background .3s, border-color .3s;
    }
    .wcard:hover { 
        background: rgba(204,34,0,.1); 
        border-color: rgba(204,34,0,.1); 
    }
    .wcard i { 
        font-size: 1.25rem; 
        margin-bottom: 10px; 
        display: block; 
    }
    .wcard.r i {
         color: rgb(250, 4, 4); 
        } 
        .wcard.b i {
             color:rgb(250, 4, 4); 
            }
    .wcard h5 { 
        font-size: .92rem; 
        font-weight: 700; 
        color: var(--white); 
        margin-bottom: 4px; 
    }
    .wcard p  {
         font-size: .78rem; 
         color: white; 
         line-height: 1.5; 
         margin: 0; }

    .who-visual { }

    .who-big {
      background: linear-gradient(140deg, var(--red) 0%, var(--blue) 100%);
      border-radius: 20px; 
      padding: 52px 40px;
      text-align: center; 
      position: relative; 
      overflow: hidden;
    }
    .who-big::before {
         content: ''; 
    position: absolute; 
    inset: -40px; 
    background: radial-gradient(circle at 30% 40%, rgba(255,255,255,.12) 0%, transparent 60%); 
}
    .who-big .wbn { 
        font-family: 'Cormorant Garamond', serif; 
        font-size: 5.5rem; 
        font-weight: 800; 
        color: var(--white); 
        display: block; 
        line-height: 1; 
        position: relative; 
        z-index: 1; 
    }
    .who-big .wbl {
         font-size: .82rem; 
         font-weight: 600; 
         color: white; 
         letter-spacing: 1.5px; 
         text-transform: uppercase; 
         margin-top: 8px; 
         display: block; 
         position: relative; 
         z-index: 1; 
        }
    .who-subs { display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 14px; 
        margin-top: 16px; 
    }
    .wsub { 
        background: rgba(255,255,255,.07); 
        border: 1px solid rgba(255,255,255,.09); 
        border-radius: 12px; 
        padding: 18px; 
        text-align: center; 
    }
    .wsub strong {
         font-family: 'Cormorant Garamond', serif; 
         font-size: 1.9rem; 
         font-weight: 800; 
         color: var(--white); 
         display: block; 
        }
    .wsub span { 
        font-size: .72rem; 
        color: white; 
        text-transform: uppercase; 
        letter-spacing: 1px; 
    }

    /* ── OFFICER ── */
    #officer { 
        background: var(--offwhite); 
    }
    .officer-grid {
         display: grid; 
         grid-template-columns: 320px 1fr; 
         gap: 64px; align-items: start; 
         margin-top: 56px; 
        }

    .officer-photo-wrap {
         position: relative; 
        }
    .officer-photo-box {
      width: 100%; 
      aspect-ratio: 3/4; 
      border-radius: 20px;
      background: linear-gradient(155deg, #dde4f0 0%, #c9d3e8 100%);
      display: flex; 
      flex-direction: column; 
      align-items: center; 
      justify-content: center; 
      gap: 16px;
      border: 3px dashed rgba(26,58,143,.22); 
      position: relative; 
      overflow: hidden;
    }
    .officer-photo-box::before {
      content: ''; 
      position: absolute; 
      inset: 0;
      background: repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(26,58,143,.04) 10px, rgba(26,58,143,.04) 11px);
    }
    .officer-photo-box i { 
        font-size: 4rem; 
        color: rgba(26,58,143,.22); 
        position: relative; 
        z-index: 1; 
    }
    .officer-photo-box p {
         font-size: .78rem; 
         color: rgba(26,58,143,.38); 
         font-weight: 600; 
         letter-spacing: 1.2px; 
         text-transform: uppercase; 
         text-align: center; 
         padding: 0 20px; 
         position: relative; 
         z-index: 1; 
         line-height: 1.6; 
        }

    .off-badge {
      position: absolute; 
      bottom: -20px; 
      left: 50%; 
      transform: translateX(-50%);
      background: var(--blue); 
      color: var(--white);
      padding: 10px 22px; 
      border-radius: 50px;
      font-size: .75rem; 
      font-weight: 700; 
      letter-spacing: .8px; 
      white-space: nowrap;
      box-shadow: 0 6px 20px rgba(26,58,143,.32);
    }

    .officer-speech {
         position: relative; 
         padding-top: 8px; 
        }
    .off-header { 
        display: flex; 
        align-items: center; 
        gap: 14px; 
        margin-bottom: 28px; 
    }
    .off-icon {
         width: 52px; 
         height: 52px; 
         border-radius: 50%; 
         background: linear-gradient(135deg, var(--red), var(--blue)); 
         display: grid; 
         place-items: center; 
         font-size: 1.2rem; 
         color: var(--white); 
         flex-shrink: 0; 
        }
    .off-header h4 { 
        font-family: 'Cormorant Garamond', serif; 
        font-size: 1.4rem; 
        font-weight: 700; 
        color: var(--black); 
        line-height: 1.2; 
    }
    .off-header em {
         font-size: .78rem; 
         color: var(--red); 
         font-weight: 600; 
         font-style: normal; 
         letter-spacing: .4px; 
         display: block; 
         margin-top: 3px; 
        }

    .off-box {
      background: var(--white);
      border-radius: 20px;
      padding: 42px 46px; 
      border-left: 5px solid var(--red);
      box-shadow: 0 8px 40px rgba(0,0,0,.08);
      position: relative;
    }
    .off-box::before {
      content: '\201C'; 
      font-family: 'Cormorant Garamond', serif;
      font-size: 9rem; 
      font-weight: 800; 
      color: var(--red);
      opacity: .1; 
      position: absolute; 
      top: -20px; left: 20px;
      line-height: 1; 
      pointer-events: none;
    }
    .off-box p { 
        font-size: .97rem; 
        color: #374151; 
        line-height: 1.9; 
        margin-bottom: 18px; 
        position: relative; 
        z-index: 1; 
    }
    .off-box p:last-of-type {
         margin-bottom: 0; 
        }
    .off-sig { 
        margin-top: 28px; 
        padding-top: 22px; 
        border-top: 1px solid #e5e7eb; 
        display: flex; 
        align-items: center; 
        gap: 16px; 
    }
    .off-sig-txt { 
        flex: 1; 
    }
    .off-sig-txt strong {
         display: block; 
         font-size: .93rem; 
         color: var(--black); 
        }
    .off-sig-txt span {
         font-size: .78rem; 
         color: var(--muted); 
        }
    .off-stamp {
         width: 50px; 
         height: 50px; 
         border-radius: 50%; 
         border: 2px solid var(--blue); 
         display: grid; 
         place-items: center; 
         color: var(--blue); 
         font-size: 1rem; 
        }

    /* ── SERVICES ── */
    #services {
         background: var(--white); 
        }
    .svc-grid {
         display: grid; 
         grid-template-columns: repeat(3,1fr); 
         gap: 26px; 
         margin-top: 52px; 
        }
    .svc-card {
      border-radius: 20px; 
      padding: 40px 32px 36px;
      border: 1px solid rgba(0,0,0,.06);
      background: var(--offwhite); 
      position: relative; 
      overflow: hidden;
      transition: transform .38s cubic-bezier(.22,.61,.36,1), box-shadow .38s, background .38s;
      cursor: default;
    }
    .svc-card::before {
         content: ''; 
         position: absolute; 
         top: 0; left: 0; right: 0; 
         height: 4px; 
         background: linear-gradient(90deg, var(--red), var(--blue)); 
         transform: scaleX(0); 
         transform-origin: left; 
         transition: transform .4s ease; 
        }
    .svc-card::after { 
        content: ''; 
        position: absolute; 
        bottom: -80px; 
        right: -80px; width: 200px; height: 200px; 
        border-radius: 50%; 
        background: radial-gradient(circle, rgba(204,34,0,.07) 0%, transparent 70%); opacity: 0; 
        transition: opacity .4s; 
    }
    .svc-card:hover {
         transform: translateY(-12px); 
         box-shadow: 0 24px 56px rgba(204,34,0,.13); 
         background: var(--white); 
        }
    .svc-card:hover::before { 
        transform: scaleX(1); 
    }
    .svc-card:hover::after  { 
        opacity: 1; 
    }
    .svc-card:hover .svc-ico { 
        background: var(--red); 
        color: var(--white); 
    }
    .svc-ico { 
        width: 60px; height: 60px; 
        border-radius: 16px; 
        background: rgba(204,34,0,.1); 
        display: grid; place-items: center; 
        font-size: 1.45rem; color: var(--red); 
        margin-bottom: 24px; 
        transition: background .35s, color .35s; 
    }
    .svc-card h4 { 
        font-family: 'Cormorant Garamond', serif; 
        font-size: 1.32rem; 
        font-weight: 700; 
        color: var(--black); 
        margin-bottom: 12px; 
    }
    .svc-card p  { 
        font-size: .88rem; 
        color: var(--muted); 
        line-height: 1.8; 
    }
    .svc-more { 
        display: inline-flex; 
        align-items: center; 
        gap: 7px; 
        margin-top: 22px; 
        color: var(--red); 
        font-size: .8rem; 
        font-weight: 700; 
        text-transform: uppercase; 
        letter-spacing: 1px; 
        opacity: 0; 
        transform: translateY(6px); 
        transition: opacity .3s, 
        transform .3s; 
    }
    .svc-more a{
      text-decoration: none;
      color: #cc2200;
    }
    .svc-more a :hover{
       transform: translateY(-2px);
    }
    .svc-card:hover .svc-more { 
        opacity: 1; transform: translateY(0); }

    /* ── FOOTER ── */
    footer { 
         background: rgba(26,58,143,.88); 
        padding-top: 72px; 
    }
    .f-inner {
      padding: 0 7vw 60px;
      display: grid; 
      grid-template-columns: 1.5fr 1fr 1fr;
      gap: 56px; 
      border-bottom: 1px solid rgba(255, 255, 255, 0.13);
    }
    .f-brand-wrap {}
    .f-logo-row { 
        display: flex; 
        align-items: center; 
        gap: 12px; margin-bottom: 18px; }
    .f-logo-img { height: 52px; 
        width: auto; filter: drop-shadow(0 0 10px rgba(204,34,0,.38)); }
    .f-logo-txt strong { 
        display: block; 
        font-family: 'Cormorant Garamond', serif; 
        font-size: 1.2rem; 
        color: var(--white); 
        font-weight: 800; 
    }
    .f-logo-txt em { 
        font-size: .62rem; 
        color: rgba(255, 255, 255, 0.623); 
        letter-spacing: 2px; 
        font-style: normal; 
        text-transform: uppercase; 
    }
    .f-brand-wrap > p { 
        font-size: .87rem;
         color: rgba(255, 255, 255, 0.842); 
         line-height: 1.8; 
         margin-bottom: 26px; 
        }
    .f-socials {
         display: flex; 
         gap: 10px; 
        }
    .fsoc { 
        width: 40px; 
        height: 40px; 
        border-radius: 10px; 
        background: rgba(255,255,255,.05); 
        border: rgba(255, 255, 255, 0.842); 
        display: grid; 
        place-items: center; 
        color:rgba(255, 255, 255, 0.842); 
        text-decoration: none; 
        font-size: .9rem; 
        transition: background .25s, color .25s, 
        border-color .25s; 
    }
    .fsoc:hover { 
        background: var(--red); 
        color: var(--white); 
        border-color: var(--red); 
    }
    .f-col h5 { 
        font-size: .8rem; 
        font-weight: 700; 
        color: white; 
        letter-spacing: 2.5px; 
        text-transform: uppercase; 
        margin-bottom: 20px; 
        padding-bottom: 12px; 
        border-bottom: 1px solid rgba(255, 255, 255, 0.253); 
    }
    .f-col ul { 
        list-style: none; 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
    }
    .f-col a {
         color: rgba(255, 255, 255, 0.842); 
        font-size: .87rem; 
        text-decoration: none; 
        display: flex; 
        align-items: center; 
        gap: 8px; 
        transition: color .2s; 
    }
    .f-col a i {
         font-size: .72rem;
          color: rgba(249, 251, 252, 0.753); 
        }
    .f-col a:hover { 
         color:rgba(255, 255, 255, 0.5);
     }
    .f-bottom {
         padding: 20px 7vw; 
         display: flex; 
         align-items: center; 
         justify-content: space-between; 
         flex-wrap: wrap; 
         gap: 10px; 
        }
    .f-bottom p {
         font-size: .76rem; 
         color:rgba(255, 255, 255, 0.842); 
        }
    .f-bottom p strong { 
        color: rgb(10, 10, 92); 
    }
    .f-bottom-links { 
        display: flex; 
        gap: 20px; 
    }
    .f-bottom-links a { 
        font-size: .73rem; 
        color: rgba(255, 255, 255, 0.842); 
        text-decoration: none; 
        transition: color .2s; }
    .f-bottom-links a:hover { 
        color:rgba(255, 255, 255, 0.5); 
    }

    /* ── REVEAL ── */
    .reveal       { 
        opacity: 0; 
        transform: translateY(36px); 
        transition: opacity .75s ease, 
        transform .75s ease; 
    }
    .reveal-l     { 
        opacity: 0; 
        transform: translateX(-36px); 
        transition: opacity .75s ease, 
        transform .75s ease; 
    }
    .reveal-r     {
         opacity: 0; 
         transform: translateX(36px);  
         transition: opacity .75s ease, 
         transform .75s ease; 
        }
    .reveal.v, .reveal-l.v, .reveal-r.v { 
        opacity: 1; 
        transform: none; 
    }

    @keyframes fadeUp { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:none; } }

    /* ── RESPONSIVE ── */
    @media (max-width: 960px) {
      .who-grid { grid-template-columns: 1fr; }
      .officer-grid { grid-template-columns: 1fr; }
      .svc-grid { grid-template-columns: 1fr 1fr; }
      .f-inner { grid-template-columns: 1fr 1fr; }
      .hero-stats-bar { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 600px) {
      section { padding: 72px 5vw; }
      .svc-grid { grid-template-columns: 1fr; }
      .f-inner { grid-template-columns: 1fr; gap: 36px; }
      .hero-stats-bar { display: none; }
      .who-cards { grid-template-columns: 1fr; }
      .off-box { padding: 30px 24px; }
      .f-bottom { flex-direction: column; text-align: center; }
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
  <a href="#" class="nav-brand">
    <img src="images/logo.png" alt="NIBS Technical College" class="nav-logo-img" onerror="this.style.display='none'"/>
  </a>
  <a href="login.php" class="nav-login">Login</a>
</nav>

<!-- HERO -->
<div class="hero">
  <div class="bg-slide active"></div>
  <div class="bg-slide"></div>
  <div class="bg-slide"></div>

  <div class="hero-content">
    <h1>Connecting <span class="acc-red">Students</span><br/>to Real-World<br/></h1><h2>INTERNSHIP</h2><span class="acc-blue">Opportunities</span>
    <p>Discover, apply, and manage internship placements with ease. NIBS Technical College's dedicated portal gives every student a structured pathway from classroom to career.</p>
    <div class="hero-cta">
      <a href="register.php" class="btn-red"> Get Started</a>
      <a href="#who" class="btn-ghost">Discover More</a>
    </div>
  </div>

  <div class="hero-dots" id="heroDots">
    <div class="hdot active" data-i="0"></div>
    <div class="hdot" data-i="1"></div>
    <div class="hdot" data-i="2"></div>
  </div>
  <div class="hero-arrows">
    <button class="harrow" id="hPrev"><i class="fas fa-chevron-left"></i></button>
    <button class="harrow" id="hNext"><i class="fas fa-chevron-right"></i></button>
  </div>

  <div class="hero-stats-bar">
    <div class="hstat"><strong>5,000+</strong><span>Enrolled Students</span></div>
    <div class="hstat"><strong>300+</strong><span>Partner Companies</span></div>
    <div class="hstat"><strong>95%</strong><span>Placement Rate</span></div>
    <div class="hstat"><strong>20+ Yrs</strong><span>Academic Excellence</span></div>
  </div>
</div>

<!-- WHO WE ARE -->
<section id="who">
  <div class="reveal">
    <h2 class="sh" style="color:var(--white);">About Us</h2>
    <p class="ss">Developing Skills &amp; Competence — shaping Kenya's most capable business professionals since our founding.</p>
  </div>
  <div class="who-grid">
    <div class="who-text reveal-l">
      <p>The Nairobi Institute of Business Studies (NIBS) is a premier institution committed to delivering practical, industry-aligned education. Our philosophy is built on the belief that every student deserves more than theory — they deserve real experience.</p>
      <p>Through our Internship &amp; Attachment Portal, NIBS bridges the gap between academic instruction and the corporate world. Students gain access to vetted companies, structured supervision, and digitized placement management — all designed to make their transition into employment seamless and impactful.</p>
      <p>Our graduates are recognized across East Africa for their competence, readiness, and professional acumen — a testament to our unwavering commitment to excellence.</p>
      <div class="who-cards">
        <div class="wcard r"><i class="fas fa-award"></i><h5>Accredited Programs</h5><p>Nationally recognized qualifications aligned to industry standards.</p></div>
        <div class="wcard b"><i class="fas fa-handshake"></i><h5>Industry Partnerships</h5><p>300+ vetted partner companies across all major sectors.</p></div>
        <div class="wcard r"><i class="fas fa-users"></i><h5>Student-Centered</h5><p>Dedicated officers guiding every student through placement.</p></div>
        <div class="wcard b"><i class="fas fa-chart-line"></i><h5>Proven Results</h5><p>95% internship placement rate across all departments.</p></div>
      </div>
    </div>
    <div class="reveal-r">
      <div class="who-big">
        <span class="wbn">20+</span>
        <span class="wbl">Years of Academic Excellence</span>
      </div>
      <div class="who-subs">
        <div class="wsub"><strong>5K+</strong><span>Students</span></div>
        <div class="wsub"><strong>300+</strong><span>Partners</span></div>
        <div class="wsub"><strong>95%</strong><span>Placed</span></div>
        <div class="wsub"><strong>50+</strong><span>Programs</span></div>
      </div>
    </div>
  </div>
</section>

<div class="stripe"></div>

<!-- ATTACHMENT OFFICER REMARKS -->
<section id="officer">
  <div class="reveal" style="text-align:center; max-width:600px; margin:0 auto;">
    <div class="pill" style="justify-content:center;"><div class="pill-dot b"><i class="fas fa-user-tie"></i></div><span>Attachment Officer's Remarks</span></div>
    <h2 class="sh">A Word on Internship<br/>&amp; Attachment Placement</h2>
    <p class="ss" style="margin:0 auto;">Guidance from the NIBS Attachment &amp; Industrial Placement Office on what to expect and how to excel.</p>
  </div>

  <div class="officer-grid">
    <!-- Image (left) -->
    <div class="officer-photo-wrap reveal-l">
      <div class="officer-photo-box">
        <i class="fas fa-user-circle"></i>
        <p>Attachment Officer<br/>Photo Goes Here</p>
      </div>
      <div class="off-badge">Attachment &amp; Placement Officer</div>
    </div>

    <!-- Remarks (right) -->
    <div class="officer-speech reveal-r">
      <div class="off-header">
        <div class="off-icon"><i class="fas fa-user-tie"></i></div>
        <div>
          <h4>Office of Industrial Attachment</h4>
          <em>NIBS Technical College — Placement Coordination Unit</em>
        </div>
      </div>
      <div class="off-box">
        <p>Welcome to the NIBS Internship and Attachment Portal. As the Attachment Officer at this institution, it is my privilege to oversee the placement of our students into meaningful, career-defining industrial experiences. Internship and attachment programs are not mere formalities — they are a critical bridge between your academic journey and your professional life.</p>
        <p>At NIBS, we take great care to ensure that every student is placed in an environment that aligns with their area of study, professional goals, and personal growth. Our partnerships with companies across Kenya give you access to a wide spectrum of industries, from finance and ICT to hospitality and engineering.</p>
        <p>I encourage all students to approach their internship period with discipline, curiosity, and a willingness to learn. Keep your logbooks updated, maintain professionalism at all times, and do not hesitate to reach out to this office should you face any challenges during your placement.</p>
        <p>This portal has been specifically designed to make your attachment experience smoother — from searching for openings to submitting your final reports. Use it fully, and let it work for you.</p>
        <div class="off-sig">
          <div class="off-sig-txt">
            <strong>The Attachment &amp; Industrial Placement Officer</strong>
            <span>NIBS Technical College, Nairobi</span>
          </div>
          <div class="off-stamp"><i class="fas fa-stamp"></i></div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="stripe"></div>

<!-- SERVICES -->
<section id="services">
  <div class="reveal">
    <div class="pill"><div class="pill-dot r"><i class="fas fa-cogs"></i></div><span>Our Core Services</span></div>
    <h2 class="sh">What the Portal<br/>Offers You</h2>
    <p class="ss">Everything you need to find, apply, and succeed in your internship program — all in one powerful platform.</p>
  </div>
  <div class="svc-grid">
    <div class="svc-card reveal">
      <div class="svc-ico"><i class="fas fa-search-location"></i></div>
      <h4>Internship Search &amp; Discovery</h4>
      <p>Browse hundreds of verified internship listings tailored to your course and career interests. Filter by industry, location, duration, and stipend to find your perfect opportunity.</p>
      <span class="svc-more"><a href="dashboard.html"> Explore Listings</a> <i class="fas fa-arrow-right"></i></span>
    </div>
    <div class="svc-card reveal">
      <div class="svc-ico"><i class="fas fa-file-signature"></i></div>
      <h4>Application &amp; Document Management</h4>
      <p>Submit cover letters, CVs, and academic documents digitally. Track every application in real time and receive instant notifications on status updates and interview invitations.</p>
      <span class="svc-more"><a href="dashboard.html">Manage Applications</a> <i class="fas fa-arrow-right"></i></span>
    </div>
    <div class="svc-card reveal">
      <div class="svc-ico"><i class="fas fa-chart-bar"></i></div>
      <h4>Progress Tracking &amp; Evaluation</h4>
      <p>Log daily activities, submit progress reports, and receive structured evaluations from your workplace supervisor — all securely stored and accessible to your college coordinator.</p>
      <span class="svc-more"><a href="dashboard.html"> View Dashboard</a> <i class="fas fa-arrow-right"></i></span>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="f-inner">
    <div class="f-brand-wrap">
      <div class="f-logo-row">
        <img src="logo.png" alt="NIBS" class="f-logo-img" onerror="this.style.display='none'"/>
        <div class="f-logo-txt">
          <strong>NIBS Technical College</strong>
          <em>Developing Skills &amp; Competence</em>
        </div>
      </div>
      <p>The Nairobi Institute of Business Studies Internship &amp; Attachment Portal — connecting students with career-defining opportunities and building Kenya's next generation of professionals.</p>
      <div class="f-socials">
        <a href="#" class="fsoc" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="fsoc" aria-label="X / Twitter"><i class="fab fa-x-twitter"></i></a>
        <a href="#" class="fsoc" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
        <a href="#" class="fsoc" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="#" class="fsoc" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
      </div>
    </div>

    <div class="f-col">
      <h5>Quick Links</h5>
      <ul>
        <li><a href="#who"><i class="fas fa-chevron-right"></i> About NIBS</a></li>
        <li><a href="#officer"><i class="fas fa-chevron-right"></i> Attachment Officer</a></li>
        <li><a href="#services"><i class="fas fa-chevron-right"></i> Our Services</a></li>
        <li><a href="#login"><i class="fas fa-chevron-right"></i> Login to Portal</a></li>
      </ul>
    </div>

    <div class="f-col">
      <h5>Contact Us</h5>
      <ul>
        <li><a href="mailto:internships@nibs.ac.ke"><i class="fas fa-envelope"></i> internships@nibs.ac.ke</a></li>
        <li><a href="tel:+254200000000"><i class="fas fa-phone"></i> +254 20 000 0000</a></li>
        <li><a href="#"><i class="fas fa-map-marker-alt"></i> Nairobi, Kenya</a></li>
        <li><a href="#"><i class="fas fa-clock"></i> Mon–Fri: 8:00am – 5:00pm</a></li>
      </ul>
    </div>
  </div>

  <div class="f-bottom">
    <p>&copy; <span id="yr"></span> <strong>NIBS Technical College</strong>. All Rights Reserved. &nbsp;|&nbsp; Internship &amp; Attachment Management System</p>
    <div class="f-bottom-links">
      <a href="#">Privacy Policy</a>
      <a href="#">Terms of Use</a>
      <a href="#">Support</a>
    </div>
  </div>
</footer>

<script>
  document.getElementById('yr').textContent = new Date().getFullYear();

  // Hero BG slider
  const bgs = document.querySelectorAll('.bg-slide');
  const dots = document.querySelectorAll('.hdot');
  let cur = 0, t;

  function go(n) {
    bgs[cur].classList.remove('active'); dots[cur].classList.remove('active');
    cur = (n + bgs.length) % bgs.length;
    bgs[cur].classList.add('active'); dots[cur].classList.add('active');
  }
  function start() { t = setInterval(() => go(cur + 1), 5500); }
  function reset() { clearInterval(t); start(); }

  document.getElementById('hNext').addEventListener('click', () => { go(cur+1); reset(); });
  document.getElementById('hPrev').addEventListener('click', () => { go(cur-1); reset(); });
  dots.forEach(d => d.addEventListener('click', () => { go(+d.dataset.i); reset(); }));
  start();

  // Scroll reveal
  const els = document.querySelectorAll('.reveal, .reveal-l, .reveal-r');
  const io = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('v'); io.unobserve(e.target); } });
  }, { threshold: 0.1 });
  els.forEach(el => io.observe(el));
</script>
</body>
</html>