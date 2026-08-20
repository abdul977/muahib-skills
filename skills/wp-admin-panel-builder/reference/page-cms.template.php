<?php
/**
 * Plugin Name: Impacter Page CMS
 * Description: Dynamic, database-driven landing pages for Impacter Solutions with a secure custom editor. Content (logo, hero, text, images) is fully editable from the admin panel. Isolated & removable.
 * Version: 0.1.0
 * Author: Impacter Solutions
 */

if (!defined('ABSPATH')) { exit; }

class Impacter_Page_CMS {

    const OPT = 'impacter_cms_home';        // stored content for the home-redesign page
    const PAGE_META = '_impacter_cms_render'; // page meta flag => render our template

    public static function init() {
        add_action('init', [__CLASS__, 'rewrites']);
        add_filter('query_vars', function($v){ $v[]='impacter_admin'; return $v; });
        add_action('template_redirect', [__CLASS__, 'maybe_render_page']);
        add_action('template_redirect', [__CLASS__, 'maybe_admin']);
        add_action('updated_option', [__CLASS__, 'maybe_purge'], 10, 1);
        add_action('added_option', [__CLASS__, 'maybe_purge'], 10, 1);
        add_action('wp_print_styles', [__CLASS__, 'strip_styles'], 9999);
        add_action('updated_option', [__CLASS__, 'maybe_sync_seo'], 10, 1);
    }
    private static $purged = false;
    public static function maybe_purge($option){ if(is_string($option) && strpos($option,'impacter_cms_')===0) self::purge_cache(); }
    public static function purge_cache(){ if(self::$purged) return; self::$purged=true; if(function_exists('do_action')){ do_action('litespeed_purge_all'); } }
    public static $rendering = false;
    public static function strip_styles(){
        if(!self::$rendering) return;
        global $wp_styles; if(empty($wp_styles) || empty($wp_styles->queue)) return;
        foreach((array)$wp_styles->queue as $h){ if(preg_match('/cmplz|complianz|cookie|wpcf7|contact-form-7|newsletter|tnp/i',(string)$h)) continue; wp_dequeue_style($h); }
    }
    public static function sync_yoast($key, $pid){
        if(!$pid) return; $c = ($key==='__home__') ? get_option(self::OPT,[]) : get_option(self::CPREFIX.$key,[]);
        if(!is_array($c)) return; $mt = trim((string)($c['meta_title'] ?? '')); $md = trim((string)($c['meta_desc'] ?? ''));
        if($mt!=='') update_post_meta($pid,'_yoast_wpseo_title',$mt); if($md!=='') update_post_meta($pid,'_yoast_wpseo_metadesc',$md);
    }
    public static function maybe_sync_seo($option){
        if(!is_string($option)) return;
        if($option===self::OPT){ self::sync_yoast('__home__', 6581); return; }
        if(strpos($option, self::CPREFIX)===0){ $key=substr($option, strlen(self::CPREFIX)); if(strpos($key,'blocks_')===0||strpos($key,'rev_')===0) return; $reg=get_option('impacter_cms_registry',[]); $pid=is_array($reg)&&isset($reg[$key])?$reg[$key]:null; if(!$pid){ $q=get_posts(['post_type'=>'page','meta_key'=>'_impacter_cms_key','meta_value'=>$key,'numberposts'=>1,'suppress_filters'=>false]); if($q)$pid=$q[0]->ID; } if($pid) self::sync_yoast($key,$pid); }
    }

    /* ---------------- content model ---------------- */

    public static function schema() {
        return [
            ['t'=>'Brand', 'f'=>[
                ['k'=>'brand_logo','l'=>'Header logo (transparent)','type'=>'image'],
                ['k'=>'brand_logo_white','l'=>'Footer logo (white)','type'=>'image'],
            ]],
            ['t'=>'Hero', 'f'=>[
                ['k'=>'hero_eyebrow','l'=>'Eyebrow','type'=>'text'],
                ['k'=>'hero_h1','l'=>'Headline','type'=>'text'],
                ['k'=>'hero_h1_accent','l'=>'Headline accent (italic red)','type'=>'text'],
                ['k'=>'hero_q1_label','l'=>'Q1 label','type'=>'text'],
                ['k'=>'hero_q1_text','l'=>'Q1 answer — Who we are','type'=>'textarea'],
                ['k'=>'hero_q2_label','l'=>'Q2 label','type'=>'text'],
                ['k'=>'hero_q2_text','l'=>'Q2 answer — What we do','type'=>'textarea'],
                ['k'=>'hero_q3_label','l'=>'Q3 label','type'=>'text'],
                ['k'=>'hero_q3_text','l'=>'Q3 answer — How we help you','type'=>'textarea'],
                ['k'=>'hero_btn1','l'=>'Button 1 text','type'=>'text'],
                ['k'=>'hero_btn2','l'=>'Button 2 text','type'=>'text'],
                ['k'=>'hero_image','l'=>'Hero image','type'=>'image'],
            ]],
            ['t'=>'Positioning strip', 'f'=>[
                ['k'=>'strip','l'=>'Items (one per line)','type'=>'textarea'],
            ]],
            ['t'=>'The Gap We Close', 'f'=>[
                ['k'=>'gap_eyebrow','l'=>'Eyebrow','type'=>'text'],
                ['k'=>'gap_h2','l'=>'Heading','type'=>'text'],
                ['k'=>'gap_intro','l'=>'Intro','type'=>'textarea'],
                ['k'=>'gap_now','l'=>'Right now (one per line)','type'=>'textarea'],
                ['k'=>'gap_after','l'=>'After working with us (one per line)','type'=>'textarea'],
                ['k'=>'gap_now_image','l'=>'Right-now image','type'=>'image'],
                ['k'=>'gap_after_image','l'=>'After image','type'=>'image'],
                ['k'=>'gap_close_h3','l'=>'Closing heading','type'=>'text'],
                ['k'=>'gap_close_p','l'=>'Closing text','type'=>'textarea'],
            ]],
            ['t'=>'Who We Serve', 'f'=>[
                ['k'=>'serve_eyebrow','l'=>'Eyebrow','type'=>'text'],
                ['k'=>'serve_h2','l'=>'Heading','type'=>'text'],
                ['k'=>'serve_intro','l'=>'Intro','type'=>'textarea'],
                ['k'=>'serve_1_title','l'=>'Card 1 title','type'=>'text'],
                ['k'=>'serve_1_text','l'=>'Card 1 text','type'=>'textarea'],
                ['k'=>'serve_2_title','l'=>'Card 2 title','type'=>'text'],
                ['k'=>'serve_2_text','l'=>'Card 2 text','type'=>'textarea'],
                ['k'=>'serve_3_title','l'=>'Card 3 title','type'=>'text'],
                ['k'=>'serve_3_text','l'=>'Card 3 text','type'=>'textarea'],
                ['k'=>'serve_4_title','l'=>'Card 4 title','type'=>'text'],
                ['k'=>'serve_4_text','l'=>'Card 4 text','type'=>'textarea'],
            ]],
            ['t'=>'Our Systems', 'f'=>[
                ['k'=>'sys_h2','l'=>'Heading','type'=>'text'],
                ['k'=>'sys_intro','l'=>'Intro','type'=>'text'],
                ['k'=>'sys_1_kicker','l'=>'System 1 kicker','type'=>'text'],
                ['k'=>'sys_1_title','l'=>'System 1 title','type'=>'text'],
                ['k'=>'sys_1_text','l'=>'System 1 text','type'=>'textarea'],
                ['k'=>'sys_2_kicker','l'=>'System 2 kicker','type'=>'text'],
                ['k'=>'sys_2_title','l'=>'System 2 title','type'=>'text'],
                ['k'=>'sys_2_text','l'=>'System 2 text','type'=>'textarea'],
                ['k'=>'sys_3_kicker','l'=>'System 3 kicker','type'=>'text'],
                ['k'=>'sys_3_title','l'=>'System 3 title','type'=>'text'],
                ['k'=>'sys_3_text','l'=>'System 3 text','type'=>'textarea'],
                ['k'=>'sys_4_kicker','l'=>'System 4 kicker','type'=>'text'],
                ['k'=>'sys_4_title','l'=>'System 4 title','type'=>'text'],
                ['k'=>'sys_4_text','l'=>'System 4 text','type'=>'textarea'],
            ]],
            ['t'=>'Impact band', 'f'=>[
                ['k'=>'impact_1_num','l'=>'Stat 1 number','type'=>'text'],
                ['k'=>'impact_1_label','l'=>'Stat 1 label','type'=>'text'],
                ['k'=>'impact_2_num','l'=>'Stat 2 number','type'=>'text'],
                ['k'=>'impact_2_label','l'=>'Stat 2 label','type'=>'text'],
                ['k'=>'impact_3_num','l'=>'Stat 3 number','type'=>'text'],
                ['k'=>'impact_3_label','l'=>'Stat 3 label','type'=>'text'],
                ['k'=>'impact_4_num','l'=>'Stat 4 number','type'=>'text'],
                ['k'=>'impact_4_label','l'=>'Stat 4 label','type'=>'text'],
            ]],
            ['t'=>'Founder', 'f'=>[
                ['k'=>'founder_name','l'=>'Name','type'=>'text'],
                ['k'=>'founder_role','l'=>'Role','type'=>'text'],
                ['k'=>'founder_quote','l'=>'Pull quote','type'=>'textarea'],
                ['k'=>'founder_p1','l'=>'Paragraph 1','type'=>'textarea'],
                ['k'=>'founder_p2','l'=>'Paragraph 2','type'=>'textarea'],
                ['k'=>'founder_image','l'=>'Photo','type'=>'image'],
                ['k'=>'linkedin_url','l'=>'LinkedIn profile URL','type'=>'text'],
            ]],
            ['t'=>'Impacter Digest', 'f'=>[
                ['k'=>'digest_h2','l'=>'Heading','type'=>'text'],
                ['k'=>'digest_p','l'=>'Text','type'=>'textarea'],
                ['k'=>'digest_1_title','l'=>'Card 1 title','type'=>'text'],
                ['k'=>'digest_1_image','l'=>'Card 1 image','type'=>'image'],
                ['k'=>'digest_2_title','l'=>'Card 2 title','type'=>'text'],
                ['k'=>'digest_2_image','l'=>'Card 2 image','type'=>'image'],
                ['k'=>'digest_3_title','l'=>'Card 3 title','type'=>'text'],
                ['k'=>'digest_3_image','l'=>'Card 3 image','type'=>'image'],
            ]],
            ['t'=>'Call to action', 'f'=>[
                ['k'=>'cta_eyebrow','l'=>'Eyebrow','type'=>'text'],
                ['k'=>'cta_h2','l'=>'Heading','type'=>'text'],
                ['k'=>'cta_p','l'=>'Text','type'=>'textarea'],
                ['k'=>'cta_btn','l'=>'Button text','type'=>'text'],
            ]],
            ['t'=>'Footer', 'f'=>[
                ['k'=>'footer_text','l'=>'About text','type'=>'textarea'],
                ['k'=>'footer_tagline','l'=>'Bottom tagline','type'=>'text'],
            ]],
        ];
    }

    public static function content() {
        $saved = get_option(self::OPT, []);
        if (!is_array($saved)) { $saved = []; }
        return array_merge(self::defaults(), $saved);
    }

    public static function defaults() {
        return [
            'brand_logo'=>'', 'brand_logo_white'=>'',
            'hero_eyebrow'=>'Agrifood Business Advisory · Africa',
            'hero_h1'=>'Grow your agrifood business —',
            'hero_h1_accent'=>'profitably, with nutrition at the core.',
            'hero_q1_label'=>'Who we are',
            'hero_q1_text'=>'An African agrifood business & food systems advisory.',
            'hero_q2_label'=>'What we do',
            'hero_q2_text'=>'We help agrifood SMEs grow profitably — strengthening pricing, systems, markets, and nutrition value.',
            'hero_q3_label'=>'How we help you',
            'hero_q3_text'=>'Four systems that move your business from hustle to investment-ready.',
            'hero_btn1'=>'Book a Clarity Session',
            'hero_btn2'=>'Explore our systems',
            'hero_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/Web-pic-840x560.png',
            'strip'=>"Commercial thinking\nFood systems insight\nNutrition expertise\nPractical management support",
            'gap_eyebrow'=>'The Gap We Close',
            'gap_h2'=>'Agrifood businesses can do more than sell food.',
            'gap_intro'=>'African agrifood SMEs are central to the future of food security and nutrition — they produce, process, package, distribute, and sell the foods that reach households every day. Yet many are still treated as small commercial actors, not as serious contributors to healthier diets and stronger food systems.',
            'gap_now'=>"You have a product, but your pricing does not protect your margins.\nYou sell, but your records do not show your true business performance.\nYour packaging and systems are not market-ready, even though you want stronger buyers.\nYou want to apply for funding, but your business story is not clear enough.",
            'gap_now_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/2-840x560.png',
            'gap_after_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/4-840x560.png',
            'gap_after'=>"You understand where your business is strong, where it is weak, and where it is leaking money.\nYour pricing, costing, and sales channels become more deliberate.\nYour product becomes easier to position, trust, and buy.\nYour records begin to support better funding and partnership conversations.\nYour nutrition value becomes part of product design, customer trust, and market access.",
            'gap_close_h3'=>'Impacter Solutions closes the gap.',
            'gap_close_p'=>'We help agrifood businesses strengthen their products, improve their positioning, prepare for better markets, protect profitability, and make nutrition part of business growth — not an afterthought.',
            'serve_eyebrow'=>'Who We Serve',
            'serve_h2'=>'We support the people shaping African food systems from the ground up.',
            'serve_intro'=>'We work with agrifood businesses and the institutions that support them — combining commercial thinking, food systems insight, nutrition expertise, and practical management support.',
            'serve_1_title'=>'Food processors & value-added food brands',
            'serve_1_text'=>'You have a product people like, but growth is still hard because pricing, packaging, records, and systems are not yet strong enough. We help you move from a good product to a growth-ready business.',
            'serve_2_title'=>'Women & youth-led agrifood SMEs',
            'serve_2_text'=>'You are doing serious work, but too much depends on founder effort, informal sales, and inconsistent systems. We help you move from survival mode to structured growth.',
            'serve_3_title'=>'Growth-stage agrifood businesses',
            'serve_3_text'=>'You have moved beyond the idea stage, but larger buyers, investors, and partners need stronger proof of readiness. We help you move from local traction to bigger markets.',
            'serve_4_title'=>'Donors, governments & development partners',
            'serve_4_text'=>'You support agrifood SMEs, but training alone does not always translate into stronger business outcomes. We help you turn SME support into measurable business readiness and food systems value.',
            'sys_h2'=>'Four systems that strengthen the business behind your product.',
            'sys_intro'=>'A clear pathway — from diagnosis, to market, to funding, to trust.',
            'sys_1_kicker'=>'Growth System','sys_1_title'=>'Business Growth Diagnostic','sys_1_text'=>"We identify your business's current position, the obstacles to growth, and the problems we must solve first.",
            'sys_2_kicker'=>'Market System','sys_2_title'=>'Market Readiness & Positioning','sys_2_text'=>'We prepare agrifood SMEs for better customers, stronger buyers, clearer positioning, and more serious market conversations.',
            'sys_3_kicker'=>'Funding System','sys_3_title'=>'Investment Readiness','sys_3_text'=>'We help SMEs prepare before they chase grants, loans, investors, buyers, or strategic partnerships.',
            'sys_4_kicker'=>'Trust System','sys_4_title'=>'Food Safety, Quality & Nutrition','sys_4_text'=>'We help food businesses turn product quality, labeling, nutrition, and consumer trust into growth advantages.',
            'impact_1_num'=>'4','impact_1_label'=>'Systems in one advisory pathway',
            'impact_2_num'=>'20+ yrs','impact_2_label'=>'Founder experience across Africa',
            'impact_3_num'=>'SDG 2','impact_3_label'=>'Nutrition & food-security aligned',
            'impact_4_num'=>'SME → Ready','impact_4_label'=>'From hustle to investment-ready',
            'founder_name'=>'Dr. Maryam Habib',
            'founder_role'=>'Public Health, Nutrition & Food Systems Specialist',
            'founder_quote'=>'The goal is not to make businesses look polished on paper — it is to help them work better, sell better, compete better, and contribute to healthier African food systems.',
            'founder_p1'=>'The visionary founder and CEO of Impacter Solutions — a certified business development service provider and management consultant, with over two decades across public institutions, donor and international NGOs, and the private sector, within Nigeria and across the African continent.',
            'founder_p2'=>'Her work sits at the intersection of agrifood business growth, food systems strategy, nutrition policy, and management consulting — diagnosing growth bottlenecks, improving systems, sharpening market positioning, and connecting enterprise development with healthier food systems.',
            'founder_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/4-840x560.png',
            'linkedin_url'=>'https://www.linkedin.com/in/dr-maryam-habib-ba039622/',
            'digest_h2'=>'Our thinking on agrifood SMEs, food systems, and nutrition — in your inbox.',
            'digest_p'=>'Practical insights on agrifood SME business growth and the future of food systems in Africa.',
            'digest_1_title'=>'From hustle-led to system-led growth','digest_1_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/2-840x560.png',
            'digest_2_title'=>'Making nutrition part of business growth','digest_2_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/Untitled-1000-x-630-px-6-840x560.png',
            'digest_3_title'=>'Get investment-ready before you chase funding','digest_3_image'=>'https://impactersolutions.com/wp-content/uploads/2026/05/3-1-840x560.png',
            'cta_eyebrow'=>'Ready to begin?',
            'cta_h2'=>"Let's discuss the right support for your agrifood business or program.",
            'cta_p'=>'Book a discovery call if your business needs stronger pricing, clearer markets, better systems, investment readiness, or nutrition-informed growth support.',
            'cta_btn'=>'Book a Clarity Session',
            'footer_text'=>'Business development, food systems thinking, nutrition insight, and practical management support — in one clear advisory pathway.',
            'footer_tagline'=>'Grow profitably, through nutrition-informed strategy.',
        ];
    }

    /* ---------------- routing ---------------- */

    public static function rewrites() {
        add_rewrite_rule('^admin/?$', 'index.php?impacter_admin=1', 'top');
    }

    public static function activate() {
        self::rewrites();
        flush_rewrite_rules();
    }
    public static function deactivate() { flush_rewrite_rules(); }

    /* ---------------- front-end page render ---------------- */

    public static function maybe_render_page() {
        if (is_singular('post')) { $pid=get_queried_object_id(); if (get_post_meta($pid,'_impacter_cms_post',true)==='1'){ self::$rendering=true; nocache_headers(); echo self::render_post($pid); exit; } return; }
        if (!is_page()) { return; }
        $id = get_queried_object_id();
        if (get_post_meta($id, self::PAGE_META, true) === '1') { self::$rendering=true; self::render_page(); exit; }
        $key = get_post_meta($id, '_impacter_cms_key', true);
        if ($key) {
            $pages = self::pages();
            if (isset($pages[$key])) { self::$rendering=true; nocache_headers(); echo self::render_generic($key); exit; }
        }
    }

    public static function render_page() {
        $c = self::content();
        $e = function($k) use ($c){ return isset($c[$k]) ? esc_html($c[$k]) : ''; };
        $u = function($k) use ($c){ return isset($c[$k]) ? esc_url($c[$k]) : ''; };
        $edit = self::session() && !empty($_GET['_ed']);
        $t = function($k) use ($c,$edit){ $v=isset($c[$k])?esc_html($c[$k]):''; return $edit?'<span class="imed" data-fk="'.esc_attr($k).'">'.$v.'</span>':$v; };
        $lines = function($k) use ($c){
            $out = [];
            foreach (preg_split('/\r\n|\r|\n/', isset($c[$k])?$c[$k]:'') as $ln){ $ln=trim($ln); if($ln!=='') $out[]=$ln; }
            return $out;
        };

        // pre-build list HTML
        $strip = '';
        $si = $lines('strip');
        foreach ($si as $i=>$s){ $strip .= '<span>'.esc_html($s).'</span>'; if($i<count($si)-1) $strip.='<span class="sep">◆</span>'; }
        $now=''; foreach($lines('gap_now') as $s){ $now.='<li><span class="ic">✕</span> '.esc_html($s).'</li>'; }
        $aft=''; foreach($lines('gap_after') as $s){ $aft.='<li><span class="ic">✓</span> '.esc_html($s).'</li>'; }

        $logo = $u('brand_logo'); $logow = $u('brand_logo_white');
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo self::template($c, $e, $t, $u, $strip, $now, $aft, $logo, $logow);
    }

    public static function digest_cards_html($c){
        $q=new WP_Query(['post_type'=>'post','post_status'=>'publish','posts_per_page'=>12,'ignore_sticky_posts'=>true,'no_found_rows'=>true]);
        if(!$q->have_posts()){ wp_reset_postdata(); return ''; }
        $feat=array(); $norm=array();
        while($q->have_posts()){ $q->the_post(); $id=get_the_ID(); $cats=get_the_category();
            $cd=array('url'=>get_permalink(),'img'=>get_the_post_thumbnail_url($id,'large'),'title'=>get_the_title(),'cat'=>($cats?$cats[0]->name:'Insights'));
            if(get_post_meta($id,'_impacter_featured',true)==='1') $feat[]=$cd; else $norm[]=$cd;
        }
        wp_reset_postdata();
        $cards=array_slice(array_merge($feat,$norm),0,4); if(!$cards) return '';
        $out='';
        foreach($cards as $k=>$cd){ $im=$cd['img'];
            $out.='<a class="dcard'.($k===0?' dcard-feat':'').'" href="'.esc_url($cd['url']).'">'
                .($im?'<span class="dcard-img" style="background-image:url(\''.esc_url($im).'\')"></span>':'<span class="dcard-img dcard-noimg"></span>')
                .'<span class="dcard-body"><span class="dcard-cat">'.esc_html($cd['cat']).($k===0?' &middot; Featured':'').'</span><b>'.esc_html($cd['title']).'</b></span></a>';
        }
        return $out;
    }
    public static function template($c, $e, $t, $u, $strip, $now, $aft, $logo, $logow) {
        ob_start(); ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if(!defined('WPSEO_VERSION')): ?><title><?php echo esc_html(get_the_title()); ?> — Impacter Solutions</title><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><?php $fav=self::logos()['favicon']; if($fav) echo '<link rel="icon" href="'.esc_url($fav).'"><link rel="apple-touch-icon" href="'.esc_url($fav).'">'; ?>
<?php echo self::styles(); ?>
<?php wp_head(); ?>
</head><body id="top">
<header id="hdr"><div class="wrap nav">
  <a class="logo" href="#top"><img src="<?php echo $logo; ?>" alt="Impacter Solutions"></a>
  <nav class="nav-links"><?php echo self::nav_html(); ?></nav>
  <div class="nav-cta"><?php echo self::cta_html(); ?><button class="menu-btn" id="mbtn" aria-label="Menu">☰</button></div>
</div>
<div class="mobile-menu" id="mmenu"><?php echo self::nav_html(); ?><?php echo self::cta_html('style="margin-top:12px;justify-content:center"'); ?></div>
</header>
<main>
  <section class="hero"><span class="blob a"></span><span class="blob b"></span>
    <div class="wrap hero-grid">
      <div>
        <span class="eyebrow reveal"><?php echo $t('hero_eyebrow'); ?></span>
        <h1 class="reveal d1"><?php echo $t('hero_h1'); ?> <span class="accent"><?php echo $e('hero_h1_accent'); ?></span></h1>
        <div class="qa reveal d2">
          <div class="qa-row"><span class="qa-badge">01</span><div><span class="qa-label"><?php echo $e('hero_q1_label'); ?></span><p class="qa-text"><?php echo $e('hero_q1_text'); ?></p></div></div>
          <div class="qa-row"><span class="qa-badge">02</span><div><span class="qa-label"><?php echo $e('hero_q2_label'); ?></span><p class="qa-text"><?php echo $e('hero_q2_text'); ?></p></div></div>
          <div class="qa-row"><span class="qa-badge">03</span><div><span class="qa-label"><?php echo $e('hero_q3_label'); ?></span><p class="qa-text"><?php echo $e('hero_q3_text'); ?></p></div></div>
        </div>
        <div class="hero-actions reveal d3">
          <a class="btn btn-primary" href="<?php echo !empty($c['book_url'])?esc_url($c['book_url']):'https://meet.brevo.com/dr-maryam-habib'; ?>"><?php echo $e('hero_btn1'); ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/v2/services/')); ?>"><?php echo $e('hero_btn2'); ?></a>
        </div>
      </div>
      <div class="hero-media reveal d2">
        <div class="frame"><img src="<?php echo $u('hero_image'); ?>" alt="Agrifood business growth"></div>
      </div>
    </div>
  </section>
  <div class="strip"><div class="wrap"><?php echo $strip; ?></div></div>
  <section class="block gap" id="gap"><div class="wrap">
    <div class="sec-head reveal"><span class="eyebrow" style="color:var(--gold)"><?php echo $e('gap_eyebrow'); ?></span><h2><?php echo $e('gap_h2'); ?></h2><p><?php echo $e('gap_intro'); ?></p></div>
    <div class="gap-rows">
      <div class="gap-row reveal d1">
        <div class="panel now"><span class="tag">Right now</span><ul><?php echo $now; ?></ul></div>
        <div class="gap-media"><?php $gni=$u('gap_now_image'); ?><img src="<?php echo $gni?:'https://impactersolutions.com/wp-content/uploads/2026/05/2-840x560.png'; ?>" alt="Before working with Impacter Solutions" loading="lazy"></div>
      </div>
      <div class="gap-row reveal d2">
        <div class="panel after"><span class="tag">After working with us</span><ul><?php echo $aft; ?></ul></div>
        <div class="gap-media"><?php $gai=$u('gap_after_image'); ?><img src="<?php echo $gai?:'https://impactersolutions.com/wp-content/uploads/2026/05/4-840x560.png'; ?>" alt="After working with Impacter Solutions" loading="lazy"></div>
      </div>
    </div>
    <div class="gap-close reveal"><h3><?php echo $e('gap_close_h3'); ?></h3><p><?php echo $e('gap_close_p'); ?></p></div>
  </div></section>
  <section class="block" id="serve"><div class="wrap">
    <div class="sec-head reveal"><span class="eyebrow"><?php echo $e('serve_eyebrow'); ?></span><h2><?php echo $e('serve_h2'); ?></h2><p><?php echo $e('serve_intro'); ?></p></div>
    <div class="serve-grid">
      <?php for($i=1;$i<=4;$i++){ echo '<div class="serve-card reveal d'.$i.'"><div class="serve-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/></svg></div><h3>'.$e('serve_'.$i.'_title').'</h3><p>'.$e('serve_'.$i.'_text').'</p></div>'; } ?>
    </div>
  </div></section>
  <section class="block systems" id="systems"><div class="wrap">
    <div class="sec-head center reveal"><span class="eyebrow">Our Approach</span><h2><?php echo $e('sys_h2'); ?></h2><p><?php echo $e('sys_intro'); ?></p></div>
    <div class="journey">
      <?php for($i=1;$i<=4;$i++){ echo '<div class="sys-card reveal d'.$i.'"><div class="sys-node">0'.$i.'</div><span class="sys-kicker">'.$e('sys_'.$i.'_kicker').'</span><h3>'.$e('sys_'.$i.'_title').'</h3><p>'.$e('sys_'.$i.'_text').'</p></div>'; } ?>
    </div>
  </div></section>
  <section class="block impact"><div class="wrap impact-grid">
    <?php for($i=1;$i<=4;$i++){ echo '<div class="reveal d'.$i.'"><div class="num">'.$e('impact_'.$i.'_num').'</div><div class="lbl">'.$e('impact_'.$i.'_label').'</div></div>'; if($i<4) echo '<div class="div"></div>'; } ?>
  </div></section>
  <section class="block" id="founder"><div class="wrap founder-grid">
    <div class="founder-media reveal"><div class="fr"><img src="<?php echo $u('founder_image'); ?>" alt="<?php echo $e('founder_name'); ?>"></div><?php $li=$u('linkedin_url'); $li=$li?:'https://www.linkedin.com/in/dr-maryam-habib-ba039622/'; ?><a class="founder-li" href="<?php echo $li; ?>" target="_blank" rel="noopener">Connect on LinkedIn <svg viewBox="0 0 24 24" fill="currentColor" style="width:16px;height:16px"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.49 6 1.12 6 0 4.88 0 3.5 0 2.12 1.12 1 2.49 1 3.87 1 4.98 2.12 4.98 3.5zM.24 8h4.5v14H.24V8zm7.5 0h4.32v1.92h.06c.6-1.14 2.07-2.34 4.26-2.34 4.56 0 5.4 3 5.4 6.9V22h-4.5v-6.72c0-1.6-.03-3.66-2.22-3.66-2.22 0-2.56 1.74-2.56 3.54V22h-4.5V8z"/></svg></a><span class="accentbar"></span></div>
    <div class="founder reveal d1">
      <span class="eyebrow">Founder / CEO</span><h2><?php echo $e('founder_name'); ?></h2><div class="role"><?php echo $e('founder_role'); ?></div>
      <p class="quote">“<?php echo $e('founder_quote'); ?>”</p>
      <p><?php echo $e('founder_p1'); ?></p><p><?php echo $e('founder_p2'); ?></p>
    </div>
  </div></section>
  <?php $dcards=self::digest_cards_html($c); ?>
  <section class="block digest" id="digest"><div class="wrap digest-grid<?php echo $dcards===''?' digest-solo':''; ?>">
    <div class="reveal"><span class="eyebrow" style="color:var(--gold)">Impacter Digest</span><h2><?php echo $e('digest_h2'); ?></h2><p><?php echo $e('digest_p'); ?></p>
      <div class="subscribe-live"><?php echo do_shortcode('[newsletter_form]'); ?></div>
    </div>
    <?php if($dcards!==''): ?><div class="digest-cards reveal d1"><?php echo $dcards; ?></div><?php endif; ?>
  </div></section>
  <section class="block cta" id="cta"><div class="wrap reveal">
    <span class="eyebrow" style="color:#ffe0a6;justify-content:center"><?php echo $e('cta_eyebrow'); ?></span>
    <h2><?php echo $e('cta_h2'); ?></h2><p><?php echo $t('cta_p'); ?></p>
    <a class="btn btn-gold" href="<?php echo !empty($c['book_url'])?esc_url($c['book_url']):'https://meet.brevo.com/dr-maryam-habib'; ?>" style="font-size:16px;padding:17px 38px"><?php echo $e('cta_btn'); ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
  </div></section>
</main>
<footer><div class="wrap">
  <div class="foot-grid">
    <div><div class="logo" style="background:#fff;padding:9px 13px;border-radius:12px;display:inline-block"><img src="<?php echo $logow; ?>" alt="Impacter Solutions" style="height:40px;display:block"></div><p style="max-width:27em;color:#8b96b5"><?php echo $e('footer_text'); ?></p></div>
    <div><h4>Explore</h4><ul><li><a href="#gap">The Gap We Close</a></li><li><a href="#serve">Who We Serve</a></li><li><a href="#systems">Our Systems</a></li><li><a href="#founder">Founder</a></li></ul></div>
    <div><h4>Our Systems</h4><ul><li><a href="#systems">Growth System</a></li><li><a href="#systems">Market System</a></li><li><a href="#systems">Funding System</a></li><li><a href="#systems">Trust System</a></li></ul></div>
    <div><h4>Connect</h4><ul><li><a href="mailto:info@impactersolutions.com">info@impactersolutions.com</a></li><li><a href="tel:+2348161329114">+234 816 132 9114</a></li><li><a href="/v2/contact/">Contact Us</a></li></ul></div>
  </div>
  <div class="foot-bottom"><span>© <?php echo date('Y'); ?> Impacter Solutions. All rights reserved.</span><span><a href="/v2/privacy-policy/" style="color:inherit;text-decoration:underline">Privacy Policy</a> &nbsp;&middot;&nbsp; <?php echo $e('footer_tagline'); ?></span></div>
</div></footer>
<script>
var hdr=document.getElementById('hdr');window.addEventListener('scroll',function(){hdr.classList.toggle('scrolled',window.scrollY>16)});
var mbtn=document.getElementById('mbtn'),mmenu=document.getElementById('mmenu');mbtn.addEventListener('click',function(){mmenu.style.display=mmenu.style.display==='flex'?'none':'flex'});
var io=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}})},{threshold:.12});
document.querySelectorAll('.reveal').forEach(function(el){io.observe(el)});
</script>
<?php wp_footer(); ?>
</body></html><?php
        return ob_get_clean();
    }

    public static function styles() {
        return <<<CSS
<style>
:root{--navy:#0f235d;--navy-900:#091438;--red:#8b0000;--red-600:#a11414;--gold:#eab526;--ink:#16203a;--muted:#5b6478;--line:#e8e4db;--cream:#faf8f3;--green:#2f7d4f;--shadow-sm:0 6px 20px -12px rgba(15,35,93,.3);--shadow:0 24px 60px -28px rgba(15,35,93,.42);--shadow-lg:0 40px 90px -40px rgba(15,35,93,.5);--radius:22px}
*{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth;overflow-x:clip}
body{font-family:'Inter',system-ui,sans-serif;color:var(--ink);background:#fff;line-height:1.65;-webkit-font-smoothing:antialiased;overflow-x:hidden}
h1,h2,h3,h4{font-family:'Poppins',Georgia,serif;line-height:1.08;color:var(--navy);font-weight:600;letter-spacing:-.01em}
a{color:inherit;text-decoration:none}img{max-width:100%;display:block}
.wrap{max-width:1200px;margin:0 auto;padding:0 26px}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:12px;letter-spacing:.18em;text-transform:uppercase;color:var(--red)}
.eyebrow::before{content:"";width:26px;height:2px;background:var(--gold);border-radius:2px}
.btn{display:inline-flex;align-items:center;gap:.55em;font-weight:600;font-size:15px;padding:14px 28px;border-radius:999px;border:1.5px solid transparent;cursor:pointer;transition:.25s}
.btn svg{width:17px;height:17px}
.btn-primary{background:var(--gold);color:var(--navy-900);box-shadow:0 12px 28px -12px rgba(234,181,38,.5)}
.btn-primary:hover{filter:brightness(1.06);transform:translateY(-2px)}
.btn-ghost{background:transparent;color:var(--navy);border-color:rgba(15,35,93,.22)}.btn-ghost:hover{border-color:var(--navy);background:rgba(15,35,93,.04)}
.btn-gold{background:var(--gold);color:var(--navy-900)}.btn-gold:hover{filter:brightness(1.06);transform:translateY(-2px)}
.reveal{opacity:0;transform:translateY(26px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.7,.2,1)}
.reveal.in{opacity:1;transform:none}.reveal.d1{transition-delay:.08s}.reveal.d2{transition-delay:.16s}.reveal.d3{transition-delay:.24s}.reveal.d4{transition-delay:.32s}
header{position:sticky;top:0;z-index:60;background:rgba(255,255,255,.82);backdrop-filter:blur(14px);border-bottom:1px solid transparent;transition:.3s}
header.scrolled{border-color:var(--line);box-shadow:var(--shadow-sm)}
.nav{display:flex;align-items:center;justify-content:space-between;height:82px;transition:.3s}
header.scrolled .nav{height:70px}.nav .logo img{height:54px;width:auto;transition:.3s}header.scrolled .nav .logo img{height:46px}
.nav-links{display:flex;gap:32px;font-size:15px;font-weight:500}.nav-hassub{position:relative}.nav-sub{position:absolute;top:100%;left:0;background:#fff;box-shadow:var(--shadow);border-radius:12px;padding:8px;min-width:205px;display:none;flex-direction:column;z-index:70}.nav-hassub:hover .nav-sub{display:flex}.nav-sub a{padding:9px 14px;border-radius:7px;white-space:nowrap;font-weight:500}.nav-sub a:hover{background:#f5f5f5}.mobile-menu .nav-hassub{display:flex;flex-direction:column}.mobile-menu .nav-sub{position:static;display:flex;box-shadow:none;padding:0 0 4px 14px;min-width:0}.nav-links a{position:relative;padding:4px 0;color:var(--ink)}
.nav-links a::after{content:"";position:absolute;left:0;bottom:-2px;width:0;height:2px;background:var(--red);transition:.25s}.nav-links a:hover{color:var(--red)}.nav-links a:hover::after{width:100%}
.nav-cta{display:flex;align-items:center;gap:14px}.menu-btn{display:none;background:none;border:0;font-size:26px;color:var(--navy);cursor:pointer}
.mobile-menu{display:none;flex-direction:column;padding:10px 26px 20px;background:#fff;border-bottom:1px solid var(--line)}.mobile-menu a{padding:11px 0;font-weight:600;border-bottom:1px solid var(--line)}
.hero{position:relative;padding:90px 0 80px;overflow:hidden;background:radial-gradient(1100px 560px at 82% -8%,#eef2fb 0,rgba(238,242,251,0) 60%),linear-gradient(180deg,var(--cream),#fff)}
.blob{position:absolute;border-radius:50%;filter:blur(70px);opacity:.5;z-index:0}.blob.a{width:420px;height:420px;background:#dfe6f8;top:-120px;right:-80px}.blob.b{width:320px;height:320px;background:#f7e6c2;bottom:-120px;left:-100px;opacity:.45}
.hero-grid{position:relative;z-index:1;display:grid;grid-template-columns:1.06fr .94fr;gap:60px;align-items:center}
.hero h1{font-size:clamp(36px,4.6vw,62px);margin:20px 0 22px}.hero h1 .accent{color:var(--red);font-style:italic;font-weight:500}
.hero-actions{display:flex;gap:14px;flex-wrap:wrap}
.qa{margin:28px 0 34px;display:flex;flex-direction:column;max-width:37em}
.qa-row{display:flex;gap:16px;align-items:flex-start;padding:17px 0;border-top:1px solid var(--line)}.qa-row:first-child{border-top:0;padding-top:4px}
.qa-badge{flex:none;width:38px;height:38px;border-radius:11px;background:var(--navy);color:#fff;font-family:'Poppins';font-weight:700;font-size:15px;display:grid;place-items:center;margin-top:2px;box-shadow:var(--shadow-sm)}
.qa-row:nth-child(2) .qa-badge{background:var(--gold);color:var(--navy-900)}.qa-row:nth-child(3) .qa-badge{background:var(--red)}
.qa-label{display:block;font-size:11.5px;letter-spacing:.16em;text-transform:uppercase;color:var(--red);font-weight:700;margin-bottom:4px}
.qa-text{font-size:17.5px;color:var(--ink);font-weight:500;line-height:1.45}
.hero-media{position:relative}.hero-media .frame{border-radius:26px;overflow:hidden;box-shadow:var(--shadow-lg);border:6px solid #fff;transform:rotate(1.4deg)}
.hero-media img{width:100%;aspect-ratio:840/560;object-fit:cover}
.float-card{position:absolute;background:#fff;border-radius:16px;box-shadow:var(--shadow);padding:16px 18px;display:flex;align-items:center;gap:12px;z-index:2}
.float-card.tl{top:-24px;left:-26px;transform:rotate(-2deg)}.float-card.br{bottom:-26px;right:-20px}
.float-card .ico{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;flex:none}.float-card.tl .ico{background:rgba(47,125,79,.14);color:var(--green)}.float-card.br .ico{background:rgba(234,181,38,.18);color:#a9791a}
.float-card b{font-family:'Poppins';font-size:16px;color:var(--navy);display:block;line-height:1.1}.float-card span{font-size:12px;color:var(--muted)}
.strip{background:var(--navy);color:#cdd7f2;padding:20px 0}.strip .wrap{display:flex;flex-wrap:wrap;justify-content:center;gap:14px 40px;align-items:center;text-align:center}
.strip span{font-family:'Poppins';font-size:clamp(15px,1.6vw,19px);color:#fff}.strip .sep{color:var(--gold)}
section.block{padding:96px 0;position:relative}.sec-head{max-width:780px;margin-bottom:52px}.sec-head.center{margin-inline:auto;text-align:center}.sec-head.center .eyebrow{justify-content:center}
.sec-head h2{font-size:clamp(29px,3.4vw,46px);margin:16px 0 18px}.sec-head p{color:var(--muted);font-size:17.5px}
.gap{background:var(--navy-900);color:#e7ecfb;overflow:hidden}.gap::before{content:"";position:absolute;inset:0;background:radial-gradient(700px 340px at 15% 0,rgba(22,48,111,.7),transparent 60%),radial-gradient(600px 300px at 100% 100%,rgba(139,0,0,.25),transparent 55%);z-index:0}
.gap .wrap{position:relative;z-index:1}.gap h2{color:#fff}.gap .sec-head p{color:#aab7de}
.gap-cols{display:grid;grid-template-columns:1fr 1fr;gap:24px}
.panel{background:rgba(255,255,255,.045);border:1px solid rgba(255,255,255,.11);border-radius:var(--radius);padding:34px}
.panel.after{background:linear-gradient(160deg,rgba(234,181,38,.12),rgba(234,181,38,.03));border-color:rgba(234,181,38,.32)}
.panel .tag{display:inline-flex;font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;padding:7px 14px;border-radius:999px;margin-bottom:22px}
.panel.now .tag{background:rgba(225,70,70,.16);color:#ff9d9d}.panel.after .tag{background:rgba(234,181,38,.2);color:var(--gold)}
.panel ul{list-style:none;display:flex;flex-direction:column;gap:16px}.panel li{display:flex;gap:13px;font-size:15.5px;color:#d5ddf6;align-items:flex-start}
.panel li .ic{flex:none;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:800;margin-top:1px}
.panel.now li .ic{background:rgba(225,70,70,.22);color:#ff8c8c}.panel.after li .ic{background:rgba(47,125,79,.3);color:#8ff0b6}
.gap-close{margin-top:40px;text-align:center;max-width:760px;margin-inline:auto}.gap-close h3{color:var(--gold);font-size:30px;margin-bottom:12px;font-style:italic;font-weight:500}.gap-close p{color:#aab7de}.gap-rows{display:flex;flex-direction:column;gap:22px}.gap-row{display:grid;grid-template-columns:1.02fr .98fr;gap:24px;align-items:stretch}.gap-row .panel{margin:0}.gap-media{border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow);min-height:260px;background:rgba(255,255,255,.05)}.gap-media img{width:100%;height:100%;object-fit:cover;display:block}
.serve-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:24px}
.serve-card{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:34px;transition:.28s;position:relative;overflow:hidden}
.serve-card::after{content:"";position:absolute;top:0;left:0;width:100%;height:3px;background:linear-gradient(90deg,var(--red),var(--gold));transform:scaleX(0);transform-origin:left;transition:.35s}
.serve-card:hover{transform:translateY(-6px);box-shadow:var(--shadow);border-color:transparent}.serve-card:hover::after{transform:scaleX(1)}
.serve-ic{width:52px;height:52px;border-radius:14px;background:var(--cream);display:grid;place-items:center;color:var(--navy);margin-bottom:18px}.serve-ic svg{width:26px;height:26px}
.serve-card h3{font-size:21px;margin:0 0 12px}.serve-card p{color:var(--muted);font-size:15px}
.systems{background:linear-gradient(180deg,#fff,var(--cream))}
.journey{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;position:relative}
.journey::before{content:"";position:absolute;top:34px;left:8%;right:8%;height:2px;background:repeating-linear-gradient(90deg,var(--line) 0 8px,transparent 8px 16px);z-index:0}
.sys-card{position:relative;z-index:1;background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:28px 24px;transition:.28s}.sys-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.sys-node{width:68px;height:68px;border-radius:50%;display:grid;place-items:center;font-family:'Poppins';font-weight:700;font-size:26px;color:#fff;margin:0 auto 20px;box-shadow:0 12px 24px -10px rgba(15,35,93,.5)}
.sys-card:nth-child(1) .sys-node{background:var(--red)}.sys-card:nth-child(2) .sys-node{background:var(--gold);color:var(--navy-900)}.sys-card:nth-child(3) .sys-node{background:var(--navy)}.sys-card:nth-child(4) .sys-node{background:var(--green)}
.sys-kicker{font-size:11.5px;font-weight:700;letter-spacing:.14em;color:var(--red);text-transform:uppercase;text-align:center;display:block;margin-bottom:8px}
.sys-card h3{font-size:19px;margin-bottom:12px;text-align:center;min-height:2.2em;display:flex;align-items:center;justify-content:center}.sys-card p{color:var(--muted);font-size:14.5px;text-align:center}
.impact{background:var(--red);color:#fff}.impact-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;text-align:center;align-items:center}
.impact .num{font-family:'Poppins';font-size:clamp(30px,3.4vw,46px);color:#fff;font-weight:700;line-height:1}.impact .lbl{color:#ffd4d4;font-size:14px;margin-top:8px}.impact .div{width:1px;background:rgba(255,255,255,.25);height:52px;margin:0 auto}
.founder-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:56px;align-items:center}
.founder-media{position:relative;background:var(--navy);border-radius:26px;padding:22px 22px 26px;text-align:center}.founder-media .fr{border-radius:18px;overflow:hidden;box-shadow:var(--shadow-lg);border:6px solid #fff}.founder-media img{width:100%;height:auto;display:block}.founder-li{display:inline-flex;align-items:center;gap:9px;margin-top:20px;background:var(--gold);color:var(--navy-900);font-weight:800;font-size:14.5px;padding:14px 26px;border-radius:12px;text-decoration:none;transition:transform .2s}.founder-li:hover{transform:translateY(-2px)}
.founder-media .accentbar{position:absolute;left:-18px;bottom:32px;width:10px;height:120px;border-radius:8px;background:linear-gradient(var(--gold),var(--red))}
.founder h2{font-size:38px;margin:14px 0 4px}.founder .role{color:var(--red);font-weight:600;margin-bottom:20px}
.founder .quote{font-family:'Poppins';font-style:italic;font-size:20px;color:var(--navy);border-left:4px solid var(--gold);padding-left:20px;margin:0 0 22px}.founder p{color:var(--muted);margin-bottom:14px;font-size:15.5px}
.digest{background:var(--navy-900);color:#fff;overflow:hidden}.digest::before{content:"";position:absolute;inset:0;background:radial-gradient(600px 300px at 90% 10%,rgba(234,181,38,.14),transparent 60%);z-index:0}.digest .wrap{position:relative;z-index:1}
.digest-grid{display:grid;grid-template-columns:.82fr 1.18fr;gap:48px;align-items:start}.digest-grid.digest-solo{grid-template-columns:1fr;max-width:680px}.digest h2{color:#fff;font-size:clamp(27px,3vw,40px);margin-bottom:16px}.digest p{color:#aab7de;margin-bottom:26px}
.subscribe{display:flex;gap:10px;flex-wrap:wrap}.subscribe input{flex:1;min-width:230px;padding:15px 20px;border-radius:999px;border:1.5px solid rgba(255,255,255,.2);background:rgba(255,255,255,.06);color:#fff;font-size:15px}.subscribe input::placeholder{color:#93a1c8}
.digest-cards{display:grid;grid-template-columns:1fr 1fr;gap:16px}.dcard{display:flex;flex-direction:column;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:16px;overflow:hidden;text-decoration:none;color:#fff;transition:transform .22s,background .22s}.dcard:hover{background:rgba(255,255,255,.1);transform:translateY(-4px)}.dcard-img{display:block;height:120px;background-size:cover;background-position:center;background-color:#16264f}.dcard-noimg{background:linear-gradient(135deg,#1a2c58,#0d1b3d)}.dcard-body{padding:13px 15px 15px}.dcard-cat{display:block;font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--gold);margin-bottom:6px}.subscribe-live .tnp-field{margin-bottom:12px}.subscribe-live label{display:block;font-size:13px;color:#aab7de;margin-bottom:5px;font-weight:500}.subscribe-live input[type=text],.subscribe-live input[type=email]{width:100%;padding:12px 15px;border:1.5px solid rgba(255,255,255,.18);border-radius:10px;background:rgba(255,255,255,.06);color:#fff;font:inherit;font-size:15px}.subscribe-live input::placeholder{color:#8a97bd}.subscribe-live input[type=submit],.subscribe-live .tnp-submit{background:var(--gold)!important;color:#0f235d!important;border:0!important;padding:14px 34px!important;border-radius:10px!important;font:inherit!important;font-weight:800!important;font-size:15px!important;cursor:pointer;margin-top:8px;transition:transform .2s;width:auto!important}.subscribe-live input[type=submit]:hover{transform:translateY(-1px);filter:brightness(1.05)}.subscribe-live .tnp-field-button{text-align:left!important}
.dcard-body b{font-size:14.5px;line-height:1.35;color:#fff;font-weight:600;display:block}
.cta{background:linear-gradient(135deg,var(--navy),#081a3f);color:#fff;text-align:center;overflow:hidden}.cta::before{content:"";position:absolute;inset:0;background:radial-gradient(500px 260px at 50% -10%,rgba(234,181,38,.22),transparent 60%);z-index:0}.cta .wrap{position:relative;z-index:1}
.cta h2{color:#fff;font-size:clamp(31px,3.8vw,50px);margin-bottom:16px}.cta p{color:#ffd9d9;max-width:640px;margin:0 auto 30px;font-size:17.5px}
footer{background:#070d1f;color:#a7b1cf;padding:64px 0 30px;font-size:14.5px}.foot-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:36px;margin-bottom:44px}
footer .logo img{margin-bottom:18px}footer h4{color:#fff;font-size:12.5px;letter-spacing:.13em;text-transform:uppercase;margin-bottom:16px;font-weight:700}footer ul{list-style:none;display:flex;flex-direction:column;gap:11px}footer a:hover{color:var(--gold)}
.foot-bottom{border-top:1px solid rgba(255,255,255,.1);padding-top:24px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;color:#76829f}
@media(max-width:640px){.nav-cta>.btn{display:none}.mobile-menu .btn{display:inline-flex;width:100%}}
@media(max-width:940px){.hero-grid,.founder-grid,.digest-grid{grid-template-columns:1fr;gap:40px}.gap-cols,.gap-row,.serve-grid{grid-template-columns:1fr}.journey{grid-template-columns:1fr 1fr}.journey::before{display:none}.impact-grid{grid-template-columns:1fr 1fr}.impact .div{display:none}.foot-grid{grid-template-columns:1fr 1fr}.nav-links{display:none}.menu-btn{display:block}}
@media(max-width:560px){.journey,.impact-grid{grid-template-columns:1fr}section.block{padding:70px 0}}
</style>
CSS;
    }

    /* ================= STANDALONE ADMIN (separate from wp-admin) ================= */

    const AUTH_OPT = 'impacter_cms_auth';   // ['email'=>, 'hash'=>]
    const SESS_COOKIE = 'impacter_cms_sess';
    const SESS_TTL = 28800;                  // 8h

    public static function auth() { $a = get_option(self::AUTH_OPT, []); return is_array($a) ? $a : []; }
    public static function client_ip() {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0';
        return preg_replace('/[^0-9a-f:.]/i', '', $ip);
    }
    public static function lock_key() { return 'impacter_cms_lock_' . md5(self::client_ip()); }
    public static function is_locked() { return ((int) get_transient(self::lock_key())) >= 6; }
    public static function record_fail() {
        $n = (int) get_transient(self::lock_key()); set_transient(self::lock_key(), $n + 1, 900);
    }
    public static function clear_fail() { delete_transient(self::lock_key()); }

    public static function flash($msg = null) {
        $k = 'impacter_cms_flash_' . md5(self::client_ip());
        if ($msg === null) { $v = get_transient($k); delete_transient($k); return $v; }
        set_transient($k, $msg, 30);
    }

    public static function start_session($email) {
        $token = bin2hex(random_bytes(32));
        $csrf  = bin2hex(random_bytes(16));
        set_transient('impacter_cms_s_' . hash('sha256', $token), ['email' => $email, 'csrf' => $csrf], self::SESS_TTL);
        $secure = is_ssl();
        setcookie(self::SESS_COOKIE, $token, [
            'expires' => time() + self::SESS_TTL, 'path' => '/', 'secure' => $secure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        $_COOKIE[self::SESS_COOKIE] = $token;
        return $token;
    }
    public static function session() {
        if (empty($_COOKIE[self::SESS_COOKIE])) return false;
        $tok = preg_replace('/[^a-f0-9]/', '', $_COOKIE[self::SESS_COOKIE]);
        if (!$tok) return false;
        $data = get_transient('impacter_cms_s_' . hash('sha256', $tok));
        return is_array($data) ? $data : false;
    }
    public static function end_session() {
        if (!empty($_COOKIE[self::SESS_COOKIE])) {
            $tok = preg_replace('/[^a-f0-9]/', '', $_COOKIE[self::SESS_COOKIE]);
            delete_transient('impacter_cms_s_' . hash('sha256', $tok));
        }
        setcookie(self::SESS_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
        unset($_COOKIE[self::SESS_COOKIE]);
    }

    public static function maybe_admin() {
        if (!get_query_var('impacter_admin')) return;

        $auth = self::auth();
        $action = isset($_POST['impacter_action']) ? sanitize_key($_POST['impacter_action']) : '';
        $back = home_url('/admin/');

        // ---- handle POST (before any output) ----
        if ($action === 'login') {
            if (self::is_locked()) { self::flash('Too many attempts. Try again in ~15 minutes.'); wp_safe_redirect($back); exit; }
            $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
            $pw    = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
            $ok = !empty($auth['hash']) && strtolower($email) === strtolower($auth['email'] ?? '') && wp_check_password($pw, $auth['hash']);
            if ($ok) { self::clear_fail(); self::start_session($email); }
            else { self::record_fail(); self::flash('Invalid email or password.'); }
            wp_safe_redirect($back); exit;
        }
        if ($action === 'logout') { self::end_session(); wp_safe_redirect($back); exit; }

        // actions below require a valid session + CSRF
        if (in_array($action, ['save', 'creds', 'newpage', 'theme', 'delpage', 'duppage', 'pagemeta', 'restore', 'pagestatus', 'menu', 'newpost', 'duppost', 'delpost'], true)) {
            $sess = self::session();
            $csrf_ok = $sess && isset($_POST['csrf']) && hash_equals($sess['csrf'], (string) $_POST['csrf']);
            if (!$csrf_ok) { self::flash('Session expired — please sign in again.'); wp_safe_redirect($back); exit; }

            if ($action === 'save') {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                $pk = isset($_POST['pk']) ? sanitize_key($_POST['pk']) : 'home';
                if (strpos($pk,'post_')===0) {
                    require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/media.php';
                    $post_id=(int)substr($pk,5); $wp=get_post($post_id);
                    if($wp && $wp->post_type==='post'){
                        $upd=['ID'=>$post_id]; if(isset($_POST['post_title'])){ $tt=sanitize_text_field(wp_unslash($_POST['post_title'])); if($tt!=='') $upd['post_title']=$tt; } $upd['post_status']=((($_POST['post_status']??''))==='publish')?'publish':'draft'; wp_update_post($upd); update_post_meta($post_id,'_impacter_cms_post','1');
                        $cat=(int)($_POST['post_cat']??0); wp_set_post_categories($post_id, $cat>0?[$cat]:[]);
                        $co=get_option(self::CPREFIX.$pk,[]); if(!is_array($co))$co=[];
                        if(!empty($_FILES['up_featured']['name'])){ $aid=media_handle_upload('up_featured',$post_id); if(!is_wp_error($aid)){ set_post_thumbnail($post_id,$aid); $co['featured']=wp_get_attachment_url($aid); } }
                        elseif(!empty($_POST['featured_url'])){ $co['featured']=esc_url_raw(wp_unslash($_POST['featured_url'])); }
                        $co['meta_title']=sanitize_text_field(wp_unslash($_POST['f']['meta_title']??'')); $co['meta_desc']=sanitize_textarea_field(wp_unslash($_POST['f']['meta_desc']??''));
                        $prevB=get_option('impacter_cms_blocks_'.$pk,''); $rev=get_option('impacter_cms_rev_'.$pk,[]); if(!is_array($rev))$rev=[]; array_unshift($rev,['t'=>time(),'c'=>$co,'b'=>$prevB]); $rev=array_slice($rev,0,6); update_option('impacter_cms_rev_'.$pk,$rev);
                        update_option(self::CPREFIX.$pk,$co); self::save_blocks($pk);
                        self::flash('Article saved.'); wp_safe_redirect(add_query_arg('k',$pk,home_url('/admin/'))); exit;
                    }
                    self::flash('That article no longer exists.'); wp_safe_redirect($back); exit;
                }
                $is_home = ($pk === 'home');
                $pages = self::pages();
                if (!$is_home && !isset($pages[$pk])) { $pk='home'; $is_home=true; }
                $schema = $is_home ? self::schema() : self::gen_schema();
                $optname = $is_home ? self::OPT : (self::CPREFIX . $pk);
                $data = $is_home ? self::content() : self::page_content($pk);
                foreach ($schema as $sec) {
                    foreach ($sec['f'] as $f) {
                        $k = $f['k'];
                        // image upload (images only)
                        if ($f['type'] === 'image' && !empty($_FILES['up_' . $k]['name'])) {
                            $up = wp_handle_upload($_FILES['up_' . $k], [
                                'test_form' => false,
                                'mimes' => ['jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'],
                            ]);
                            if (isset($up['url'])) { $data[$k] = esc_url_raw($up['url']); continue; }
                        }
                        if (isset($_POST['f'][$k])) {
                            $raw = wp_unslash($_POST['f'][$k]);
                            if (!empty($f['rich'])) $data[$k] = wp_kses(self::norm_colors($raw), self::rich_allowed());
                            else $data[$k] = ($f['type'] === 'textarea') ? sanitize_textarea_field($raw)
                                      : (($f['type'] === 'image') ? esc_url_raw($raw) : sanitize_text_field($raw));
                        }
                    }
                }
                $prevC = get_option($optname, []); $prevB = $is_home ? null : get_option('impacter_cms_blocks_'.$pk, '');
                $rev = get_option('impacter_cms_rev_'.$pk, []); if(!is_array($rev)) $rev=[];
                array_unshift($rev, ['t'=>time(),'c'=>(is_array($prevC)?$prevC:[]),'b'=>$prevB]); $rev=array_slice($rev,0,6); update_option('impacter_cms_rev_'.$pk, $rev);
                update_option($optname, $data);
                if (!$is_home) self::save_blocks($pk);
                do_action('litespeed_purge_all');
                if (!empty($_POST['_autosave'])) { nocache_headers(); echo 'SAVED'; exit; }
                self::flash('Saved. Your changes are live.');
                wp_safe_redirect(add_query_arg('k', $pk, home_url('/admin/'))); exit;
            }

            if ($action === 'creds') {
                $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
                $pw    = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
                $a = self::auth();
                if ($email) $a['email'] = $email;
                if (strlen($pw) >= 8) $a['hash'] = wp_hash_password($pw);
                update_option(self::AUTH_OPT, $a);
                self::flash('Login details updated.');
                wp_safe_redirect($back); exit;
            }
            if ($action === 'newpage') {
                $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
                if ($title !== '') {
                    $nkey = 'p'.substr(md5($title.microtime(true).wp_rand()),0,8);
                    $pid = wp_insert_post(['post_title'=>$title,'post_name'=>sanitize_title($title),'post_status'=>'publish','post_type'=>'page']);
                    if ($pid && !is_wp_error($pid)) {
                        update_post_meta($pid,'_impacter_cms_key',$nkey);
                        $extra=get_option('impacter_cms_userpages',[]); if(!is_array($extra)) $extra=[];
                        $extra[$nkey]=['title'=>$title,'slug'=>get_post_field('post_name',$pid)];
                        update_option('impacter_cms_userpages',$extra);
                        $reg=get_option('impacter_cms_registry',[]); if(!is_array($reg)) $reg=[]; $reg[$nkey]=$pid; update_option('impacter_cms_registry',$reg);
                        update_option(self::CPREFIX.$nkey, ['hero_h1'=>$title,'hero_sub'=>'Tap any text on this page to edit it, or use the + button to add sections.','hero_eyebrow'=>'New page']);
                        flush_rewrite_rules(false);
                        self::flash('New page created \u2014 start editing!');
                        wp_safe_redirect(add_query_arg('k',$nkey,home_url('/admin/'))); exit;
                    }
                }
                self::flash('Could not create the page \u2014 try a different name.');
                wp_safe_redirect($back); exit;
            }
            if ($action === 'theme') {
                $t=self::theme();
                foreach(['navy','red','gold'] as $ck){ if(isset($_POST[$ck])&&preg_match('/^#[0-9a-fA-F]{3,8}$/',$_POST[$ck])) $t[$ck]=$_POST[$ck]; }
                $hf=$_POST['hfont']??''; if(in_array($hf,['','fraunces','playfair','poppins','merriweather'],true)) $t['hfont']=$hf;
                $bf=$_POST['bfont']??''; if(in_array($bf,['','inter','roboto','opensans','lato'],true)) $t['bfont']=$bf;
                update_option('impacter_cms_theme',$t);
                require_once ABSPATH.'wp-admin/includes/file.php';
                $g=get_option('impacter_cms_global',[]); if(!is_array($g))$g=[]; $amime=['jpg|jpeg|jpe'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','svg'=>'image/svg+xml','ico'=>'image/x-icon'];
                foreach([['logo_up','logo_url','brand_logo'],['fav_up','fav_url','favicon']] as $af){ list($fk,$uk,$ok)=$af; $val='';
                    if(!empty($_FILES[$fk]['name'])){ $up=wp_handle_upload($_FILES[$fk],['test_form'=>false,'mimes'=>$amime]); if(isset($up['url'])) $val=esc_url_raw($up['url']); }
                    elseif(!empty($_POST[$uk])) $val=esc_url_raw(wp_unslash($_POST[$uk]));
                    if($val){ $g[$ok]=$val; if($ok=='brand_logo') $g['brand_logo_white']=$val; } }
                update_option('impacter_cms_global',$g);
                $hm=get_option(self::OPT,[]); if(is_array($hm)&&!empty($g['brand_logo'])){ $hm['brand_logo']=$g['brand_logo']; $hm['brand_logo_white']=$g['brand_logo']; update_option(self::OPT,$hm); }
                self::flash('Brand & design updated across the whole site.');
                wp_safe_redirect(add_query_arg('k',sanitize_key($_POST['pk']??'home'),$back)); exit;
            }
            if ($action === 'duppost') {
                $pk=sanitize_key($_POST['pk']??''); if(strpos($pk,'post_')===0){ $sid=(int)substr($pk,5); $src=get_post($sid);
                    if($src){ $nid=wp_insert_post(['post_title'=>$src->post_title.' (copy)','post_status'=>'draft','post_type'=>'post','post_content'=>'']);
                        if($nid && !is_wp_error($nid)){ update_post_meta($nid,'_impacter_cms_post','1');
                            update_option('impacter_cms_blocks_post_'.$nid, get_option('impacter_cms_blocks_'.$pk,''));
                            $co=get_option(self::CPREFIX.$pk,[]); update_option(self::CPREFIX.'post_'.$nid, is_array($co)?$co:[]);
                            $cats=wp_get_post_categories($sid); if($cats) wp_set_post_categories($nid,$cats);
                            self::flash('Post duplicated \u2014 editing the copy (draft).'); wp_safe_redirect(add_query_arg('k','post_'.$nid,home_url('/admin/'))); exit; } }
                }
                self::flash('Could not duplicate this post.'); wp_safe_redirect($back); exit;
            }
            if ($action === 'delpost') {
                $pk=sanitize_key($_POST['pk']??''); if(strpos($pk,'post_')===0){ $pid=(int)substr($pk,5); if(get_post($pid)){ wp_delete_post($pid,true); delete_option('impacter_cms_blocks_'.$pk); delete_option(self::CPREFIX.$pk); delete_option('impacter_cms_rev_'.$pk); self::flash('Post deleted.'); wp_safe_redirect(home_url('/admin/')); exit; } }
                self::flash('That post no longer exists.'); wp_safe_redirect($back); exit;
            }
            if ($action === 'newpost') {
                $title=sanitize_text_field(wp_unslash($_POST['title']??'')); if($title==='') $title='Untitled article';
                $pid=wp_insert_post(['post_title'=>$title,'post_status'=>'draft','post_type'=>'post','post_content'=>'']);
                if($pid && !is_wp_error($pid)){ update_post_meta($pid,'_impacter_cms_post','1'); self::flash('New article created — pick a design and start writing!'); wp_safe_redirect(add_query_arg('k','post_'.$pid,home_url('/admin/'))); exit; }
                self::flash('Could not create the article.'); wp_safe_redirect($back); exit;
            }
            if ($action === 'menu') {
                $raw=wp_unslash($_POST['menu_items']??''); $items=[];
                foreach(preg_split('/\r\n|\r|\n/',$raw) as $ln){ $ln=trim($ln); if($ln==='')continue; $p=explode('|',$ln,2); $label=trim($p[0]??''); $url=trim($p[1]??''); if($label!==''){ $items[]=['label'=>sanitize_text_field($label),'url'=>esc_url_raw($url)]; } }
                $m=['items'=>$items,'cta_label'=>sanitize_text_field(wp_unslash($_POST['cta_label']??'')),'cta_url'=>esc_url_raw(wp_unslash($_POST['cta_url']??''))];
                update_option('impacter_cms_menu',$m);
                self::flash('Menu updated across the whole site.');
                wp_safe_redirect(add_query_arg('k',sanitize_key($_POST['pk']??'home'),$back)); exit;
            }
            if ($action === 'duppage') {
                $pk=sanitize_key($_POST['pk']??''); $pages=self::pages();
                if(isset($pages[$pk])){
                    $srcTitle=$pages[$pk]['title'].' (copy)';
                    $nkey='p'.substr(md5($srcTitle.microtime(true).wp_rand()),0,8);
                    $pid=wp_insert_post(['post_title'=>$srcTitle,'post_name'=>sanitize_title($srcTitle),'post_status'=>'publish','post_type'=>'page']);
                    if($pid&&!is_wp_error($pid)){
                        update_post_meta($pid,'_impacter_cms_key',$nkey);
                        $extra=get_option('impacter_cms_userpages',[]); if(!is_array($extra))$extra=[];
                        $extra[$nkey]=['title'=>$srcTitle,'slug'=>get_post_field('post_name',$pid)]; update_option('impacter_cms_userpages',$extra);
                        $reg=get_option('impacter_cms_registry',[]); if(!is_array($reg))$reg=[]; $reg[$nkey]=$pid; update_option('impacter_cms_registry',$reg);
                        $srcC=get_option(self::CPREFIX.$pk,[]); update_option(self::CPREFIX.$nkey,is_array($srcC)?$srcC:[]);
                        $srcB=get_option('impacter_cms_blocks_'.$pk,''); update_option('impacter_cms_blocks_'.$nkey,$srcB);
                        flush_rewrite_rules(false);
                        self::flash('Page duplicated — you are now editing the copy.');
                        wp_safe_redirect(add_query_arg('k',$nkey,$back)); exit;
                    }
                }
                self::flash('Could not duplicate this page.'); wp_safe_redirect($back); exit;
            }
            if ($action === 'delpage') {
                $pk=sanitize_key($_POST['pk']??''); $extra=get_option('impacter_cms_userpages',[]); if(!is_array($extra))$extra=[];
                if(isset($extra[$pk])){
                    $reg=get_option('impacter_cms_registry',[]); if(is_array($reg)&&isset($reg[$pk])){ wp_delete_post((int)$reg[$pk],true); unset($reg[$pk]); update_option('impacter_cms_registry',$reg); }
                    unset($extra[$pk]); update_option('impacter_cms_userpages',$extra);
                    delete_option(self::CPREFIX.$pk); delete_option('impacter_cms_blocks_'.$pk);
                    flush_rewrite_rules(false); self::flash('Page deleted.'); wp_safe_redirect($back); exit;
                }
                self::flash('Only pages you created can be deleted.'); wp_safe_redirect($back); exit;
            }
            if ($action === 'pagemeta') {
                $pk=sanitize_key($_POST['pk']??''); $extra=get_option('impacter_cms_userpages',[]); if(!is_array($extra))$extra=[];
                if(isset($extra[$pk])){
                    $nt=sanitize_text_field(wp_unslash($_POST['ptitle']??'')); $ns=sanitize_title(wp_unslash($_POST['pslug']??''));
                    $reg=get_option('impacter_cms_registry',[]); $pid=(is_array($reg)&&isset($reg[$pk]))?(int)$reg[$pk]:0;
                    if($pid){ $upd=['ID'=>$pid]; if($nt!=='')$upd['post_title']=$nt; if($ns!=='')$upd['post_name']=$ns; wp_update_post($upd);
                        if($nt!=='')$extra[$pk]['title']=$nt; if($ns!=='')$extra[$pk]['slug']=get_post_field('post_name',$pid);
                        update_option('impacter_cms_userpages',$extra); flush_rewrite_rules(false); }
                    self::flash('Page settings updated.');
                }
                wp_safe_redirect(add_query_arg('k',$pk,$back)); exit;
            }
            if ($action === 'restore') {
                $pk=sanitize_key($_POST['pk']??'home'); $i=(int)($_POST['ri']??-1);
                $rev=get_option('impacter_cms_rev_'.$pk,[]);
                if(is_array($rev)&&isset($rev[$i])){
                    $item=$rev[$i]; $is_home=($pk==='home'); $optname=$is_home?self::OPT:(self::CPREFIX.$pk);
                    $curC=get_option($optname,[]); $curB=$is_home?null:get_option('impacter_cms_blocks_'.$pk,'');
                    if(is_array($item['c'])) update_option($optname,$item['c']);
                    if(!$is_home && isset($item['b']) && $item['b']!==null) update_option('impacter_cms_blocks_'.$pk,$item['b']);
                    array_unshift($rev,['t'=>time(),'c'=>(is_array($curC)?$curC:[]),'b'=>$curB]); $rev=array_slice($rev,0,6); update_option('impacter_cms_rev_'.$pk,$rev);
                    self::flash('Restored an earlier version. Your previous version is still in history.');
                } else self::flash('That version is no longer available.');
                wp_safe_redirect(add_query_arg('k',$pk,$back)); exit;
            }
            if ($action === 'pagestatus') {
                $pk=sanitize_key($_POST['pk']??''); $st=(($_POST['status']??'')==='draft')?'draft':'publish';
                $reg=get_option('impacter_cms_registry',[]); $extra=get_option('impacter_cms_userpages',[]);
                if(is_array($extra)&&isset($extra[$pk])&&is_array($reg)&&isset($reg[$pk])){ wp_update_post(['ID'=>(int)$reg[$pk],'post_status'=>$st]); self::flash($st==='draft'?'Page hidden from visitors (saved as draft).':'Page published — now visible to everyone.'); }
                wp_safe_redirect(add_query_arg('k',$pk,$back)); exit;
            }
        }

        // ---- render ----
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        if (empty($auth['hash'])) { echo self::admin_shell('Not configured', '<p style="text-align:center">The admin login has not been set up yet.</p>'); exit; }
        if (self::session()) { echo self::render_editor(); }
        else { echo self::render_login(); }
        exit;
    }

    public static function admin_shell($title, $body) {
        $flash = self::flash();
        $f = $flash ? '<div class="flash">' . esc_html($flash) . '</div>' : '';
        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html($title) . ' — Impacter CMS</title>'
            . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
            . self::admin_css()
            . '</head><body><div class="topbar"><span class="brand">Impacter <b>CMS</b></span>'
            . (self::session() ? '<form method="post" style="margin:0"><input type="hidden" name="impacter_action" value="logout"><button class="btn ghost">Log out</button></form>' : '')
            . '</div>' . $f . '<div class="page">' . $body . '</div></body></html>';
    }

    public static function admin_css() {
        return '<style>
        :root{--navy:#0f235d;--red:#8b0000;--gold:#eab526;--ink:#16203a;--muted:#5b6478;--line:#e3e6ee;--bg:#f4f6fb}
        *{box-sizing:border-box;margin:0;padding:0}body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5}
        .topbar{background:var(--navy);color:#fff;padding:14px 22px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:10}
        .brand{font-weight:700;font-size:18px;letter-spacing:.02em}.brand b{color:var(--gold)}
        .page{max-width:900px;margin:26px auto;padding:0 20px}
        .flash{max-width:900px;margin:16px auto 0;padding:12px 18px;background:#e7f6ec;border:1px solid #b6e0c4;color:#1c6b39;border-radius:10px;font-weight:500}
        .card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:26px;margin-bottom:20px;box-shadow:0 10px 30px -20px rgba(15,35,93,.3)}
        h1{font-size:22px;margin-bottom:4px;color:var(--navy)}h2{font-size:15px;text-transform:uppercase;letter-spacing:.08em;color:var(--red);margin:0 0 14px;font-weight:700}
        label{display:block;font-size:12.5px;font-weight:600;color:var(--muted);margin:14px 0 5px}
        input[type=text],input[type=email],input[type=password],textarea{width:100%;padding:11px 13px;border:1.5px solid var(--line);border-radius:9px;font:inherit;font-size:14px;color:var(--ink);background:#fff}
        input:focus,textarea:focus{outline:none;border-color:var(--navy)}textarea{min-height:74px;resize:vertical}
        .btn{display:inline-flex;align-items:center;gap:6px;font:inherit;font-weight:600;font-size:14px;padding:11px 22px;border-radius:999px;border:1.5px solid transparent;cursor:pointer}
        .btn.primary{background:var(--red);color:#fff}.btn.primary:hover{background:#a11414}
        .btn.gold{background:var(--gold);color:#0f235d}.btn.ghost{background:transparent;border-color:rgba(255,255,255,.4);color:#fff}
        .preview{max-height:60px;margin:8px 0;border:1px solid var(--line);border-radius:6px;background:#fafbff;padding:4px}
        .file{font-size:12.5px;margin-top:6px}.hint{font-size:12px;color:var(--muted);margin-top:4px}
        .login-wrap{max-width:400px;margin:8vh auto}.login-wrap .card{padding:32px}
        .row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .save-bar{position:sticky;bottom:0;background:rgba(244,246,251,.92);backdrop-filter:blur(6px);padding:16px 0;margin-top:8px;border-top:1px solid var(--line);text-align:right}
        a.view{font-size:13px;color:var(--navy);font-weight:600}.pagenav{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}.pl{font-size:13px;font-weight:600;color:var(--navy);background:#fff;border:1px solid var(--line);padding:7px 13px;border-radius:999px;text-decoration:none}.pl.on{background:var(--navy);color:#fff;border-color:var(--navy)}@media(max-width:600px){.topbar{padding:12px 16px}.brand{font-size:16px}.page{margin:16px auto;padding:0 14px}.flash{margin:12px 14px 0;padding:11px 14px}.card{padding:18px;border-radius:14px;margin-bottom:16px}.login-wrap{margin:5vh auto;padding:0 14px;max-width:100%}.login-wrap .card{padding:22px}.row{grid-template-columns:1fr;gap:10px}.save-bar{padding:12px 0}h1{font-size:20px}input[type=text],input[type=email],input[type=password],textarea{font-size:16px;padding:12px 13px}.btn{padding:12px 20px}}'.self::block_editor_css().'
        </style>';
    }

    public static function render_login() {
        $body = '<div class="login-wrap"><div class="card">'
            . '<h1 style="text-align:center;margin-bottom:18px">Sign in</h1>'
            . '<form method="post">'
            . '<input type="hidden" name="impacter_action" value="login">'
            . '<label>Email</label><input type="email" name="email" required autocomplete="username">'
            . '<label>Password</label><input type="password" name="password" required autocomplete="current-password">'
            . '<div style="margin-top:20px;text-align:center"><button class="btn primary" style="width:100%;justify-content:center">Sign in</button></div>'
            . '</form></div></div>';
        return self::admin_shell('Sign in', $body);
    }

    public static function builder_css() {
        return '<style>
        .pbbodyel{margin:0;height:100vh;overflow:hidden;background:var(--bg)}
        .pbform{height:100vh;display:flex;flex-direction:column}
        .pbtop{display:flex;align-items:center;gap:12px;background:#0b1a44;color:#fff;padding:9px 16px;flex:none}
        .pbtop .brand{font-weight:800;font-size:15px;color:#fff}.pbtop .brand b{color:var(--gold)}
        .pbsel{font-size:11.5px;color:#aab6d6;display:flex;align-items:center;gap:8px;font-weight:600}
        .pbsel select{background:rgba(255,255,255,.13);color:#fff;border:1px solid rgba(255,255,255,.22);border-radius:8px;padding:7px 11px;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
        .pbsel select option{color:#111}
        .pbdevs{display:flex;gap:4px;margin-left:6px}
        .pbdev{width:32px;height:28px;border-radius:7px;border:0;background:rgba(255,255,255,.1);color:#c7cfe6;cursor:pointer;font-size:13px;display:grid;place-items:center}
        .pbdev.on{background:var(--gold);color:#0b1a44}.pbdev svg{width:15px;height:15px}
        .pbright{margin-left:auto;display:flex;gap:9px;align-items:center}
        .pbbtn{font:inherit;font-weight:700;font-size:13px;padding:9px 17px;border-radius:8px;border:0;cursor:pointer}
        .pbbtn.save{background:var(--red);color:#fff}.pbbtn.save:hover{background:#a11414}
        .pbbtn.ghost{background:transparent;border:1px solid rgba(255,255,255,.3);color:#fff}.pbbtn.ghost:hover{background:rgba(255,255,255,.1)}
        .pbmain{flex:1;display:grid;grid-template-columns:390px 1fr;min-height:0}
        .pbpanel{overflow-y:auto;background:#fff;border-right:1px solid var(--line);padding:14px 14px 60px}
        .pbcanvas{background:#e9edf6;overflow:auto;padding:20px;display:flex;justify-content:center;align-items:flex-start}
        .pbframe{width:100%;max-width:none;background:#fff;border-radius:10px;box-shadow:0 22px 55px -28px rgba(15,35,93,.5);overflow:hidden;transition:max-width .25s ease}
        .pbframe iframe{width:100%;height:calc(100vh - 46px - 40px);border:0;display:block;background:#fff}.imsheet{position:fixed;left:0;right:0;bottom:0;z-index:200;transform:translateY(112%);transition:transform .26s cubic-bezier(.2,.7,.2,1);background:#fff;border-top:1px solid var(--line);box-shadow:0 -12px 44px -12px rgba(15,35,93,.45);border-radius:18px 18px 0 0}.imsheet.on{transform:none}.imsheet-in{padding:16px 18px 22px;max-width:760px;margin:0 auto}.imsheet-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:11px}.imsheet-h span{font-weight:800;color:var(--navy);font-size:14px;text-transform:capitalize}.imsheet textarea{width:100%;min-height:86px;font-size:16px;padding:12px;border:1.5px solid var(--line);border-radius:9px;font:inherit;resize:vertical}.imsheet input[type=text]{width:100%;font-size:16px;padding:11px;border:1.5px solid var(--line);border-radius:9px}.imfab{position:fixed;right:18px;bottom:18px;z-index:190;width:56px;height:56px;border-radius:50%;background:var(--red);color:#fff;border:0;font-size:30px;line-height:1;cursor:pointer;box-shadow:0 10px 28px -8px rgba(139,0,0,.75)}.imfab:hover{background:#a11414}.imfabmenu{position:fixed;right:18px;bottom:84px;z-index:191;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 22px 54px -16px rgba(15,35,93,.5);padding:8px;display:none;width:250px;max-height:64vh;overflow:auto}.imfabmenu.on{display:block}.imfabmenu .imfab-h{font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);padding:8px 9px 3px}.imfabmenu button{display:block;width:100%;text-align:left;background:none;border:0;padding:10px;border-radius:8px;font:inherit;font-size:14px;font-weight:600;color:var(--navy);cursor:pointer}.imfabmenu button:hover{background:var(--bg)}
        .pbgroup{border:1px solid var(--line);border-radius:10px;margin-bottom:9px;overflow:hidden}
        .pbgroup>summary{list-style:none;cursor:pointer;padding:11px 13px;font-weight:700;font-size:12.5px;color:var(--navy);background:var(--bg);display:flex;align-items:center;justify-content:space-between}
        .pbgroup>summary::-webkit-details-marker{display:none}
        .pbgroup>summary::after{content:"\\203A";transform:rotate(90deg);color:#9aa3bd;font-size:16px}
        .pbgroup[open]>summary{border-bottom:1px solid var(--line)}.pbgroup[open]>summary::after{transform:rotate(-90deg)}
        .pbg-body{padding:11px 13px}
        .pbl{display:block;font-size:11px;font-weight:700;color:var(--muted);margin:11px 0 4px}.pbg-body>.pbl:first-child{margin-top:0}
        .pbpanel input[type=text],.pbpanel input[type=email],.pbpanel input[type=password],.pbpanel textarea{width:100%;padding:9px 11px;border:1.5px solid var(--line);border-radius:8px;font:inherit;font-size:13px;background:#fff;color:var(--ink)}
        .pbpanel input:focus,.pbpanel textarea:focus{outline:none;border-color:var(--navy)}
        .pbpanel textarea{min-height:56px;resize:vertical}
        .pbpanel .preview{max-height:70px;width:auto;border-radius:7px;margin-bottom:6px;border:1px solid var(--line);display:block}
        .pbpanel .file{font-size:12px;margin-top:5px}
        .pbflash{background:#e7f6ec;border:1px solid #b6e0c4;color:#1c6b39;padding:9px 12px;border-radius:8px;margin-bottom:10px;font-weight:600;font-size:12.5px}
        .pbhint{font-size:11.5px;color:var(--muted);margin:2px 0 8px}#ibsaveind{position:fixed;bottom:16px;left:16px;z-index:300;background:var(--navy);color:#fff;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:700;opacity:0;transition:opacity .3s;pointer-events:none;box-shadow:var(--shadow)}.ib-colorrow label{display:flex;flex-direction:column;gap:5px;align-items:flex-start}input[type=color]{width:46px;height:30px;padding:2px;border:1px solid var(--line);border-radius:6px;cursor:pointer}
        .pbmobtabs{display:none}@media(max-width:860px){.pbmobtabs{display:flex;background:#0b1a44;padding:0 12px 10px;flex:none;gap:6px}.pbmt{flex:1;background:rgba(255,255,255,.12);color:#c7cfe6;border:0;padding:11px;font:inherit;font-weight:700;font-size:13px;cursor:pointer;border-radius:8px}.pbmt.on{background:var(--gold);color:#0b1a44}.pbmain{grid-template-columns:1fr}.pbpanel{display:none;border-right:0}.pbcanvas{display:flex;padding:8px}.pbframe{max-width:none !important}.pbframe iframe{height:calc(100dvh - 165px);min-height:400px}body.pbfields .pbpanel{display:block}body.pbfields .pbcanvas{display:none}}@media(max-width:640px){.pbbodyel,.pbform{height:100vh;height:100dvh}.pbtop{flex-wrap:wrap;gap:8px;padding:10px 12px}.pbtop .brand{font-size:14px;flex:0 0 auto}.pbdevs{display:none}.pbright{margin-left:auto;gap:6px;flex-wrap:wrap}.pbbtn{font-size:12px;padding:8px 11px}.pbsel{order:5;flex:1 1 100%;font-size:11px;gap:6px;margin-top:2px}.pbsel select{flex:1;width:100%;padding:10px}.pbpanel{padding:12px 12px 44px}.pbpanel input[type=text],.pbpanel input[type=email],.pbpanel input[type=password],.pbpanel textarea{font-size:16px;padding:11px 12px}.pbgroup>summary{padding:13px}.pbg-body{padding:11px 12px}}@media(max-width:380px){.pbtop .brand{font-size:13px}.pbbtn{font-size:11.5px;padding:7px 10px}.pbright{gap:5px}}
        </style>';
    }

    public static function render_editor() {
        $key = isset($_GET['k']) ? sanitize_key($_GET['k']) : 'home';
        $is_home = ($key === 'home');
        $pages = self::pages();
        $is_post = (strpos($key,'post_')===0);
        $wp_post = $is_post ? get_post((int)substr($key,5)) : null;
        if ($is_post && (!$wp_post || $wp_post->post_type!=='post')) { $key='home'; $is_home=true; $is_post=false; }
        if (!$is_home && !$is_post && !isset($pages[$key])) { $key='home'; $is_home=true; }
        $schema = $is_home ? self::schema() : ($is_post ? [] : self::gen_schema());
        $c = $is_home ? self::content() : self::page_content($key);
        $th = self::theme();
        $sess = self::session();
        $csrf = esc_attr($sess['csrf']);
        $title = $is_home ? 'Home' : ($is_post ? get_the_title((int)substr($key,5)) : $pages[$key]['title']);
        if ($is_home) { $p=get_page_by_path('home-redesign'); $view=$p?get_permalink($p->ID):home_url('/home-redesign/'); }
        elseif ($is_post) { $view=get_permalink((int)substr($key,5)); }
        else { $view=self::page_permalink($key); }
        $opts='<option value="home"'.($is_home?' selected':'').'>Home</option>';
        foreach($pages as $pk=>$pg){ $opts.='<option value="'.esc_attr($pk).'"'.($key===$pk?' selected':'').'>'.esc_html($pg['title']).'</option>'; }
        $cmsposts=self::cms_posts(); if($cmsposts){ $opts.='<optgroup label="Blog posts">'; foreach($cmsposts as $ppid=>$ppt){ $ppk='post_'.$ppid; $opts.='<option value="'.esc_attr($ppk).'"'.($key===$ppk?' selected':'').'>'.esc_html($ppt).'</option>'; } $opts.='</optgroup>'; }
        $flash=self::flash(); $fl=$flash?'<div class="pbflash">'.esc_html($flash).'</div>':'';
        $pvsrc = add_query_arg(['_pb'=>substr(md5($csrf.$key),0,6),'_ed'=>'1','_pv'=>time()], $view);
        ob_start(); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html($title); ?> — Impacter CMS</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php echo self::admin_css(); ?><?php echo self::builder_css(); ?>
</head><body class="pbbodyel">
<form method="post" enctype="multipart/form-data" class="pbform" id="pbform">
  <input type="hidden" name="impacter_action" value="save">
  <input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>">
  <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
  <div class="pbtop">
    <span class="brand">Impacter <b>CMS</b></span>
    <label class="pbsel">Editing
      <select onchange="if(!confirm('Switch page? Unsaved changes will be lost.')){this.value='<?php echo esc_attr($key); ?>';return;}location.href='?k='+this.value">
        <?php echo $opts; ?>
      </select>
    </label>
    <button type="button" id="pbnew" class="pbbtn ghost" style="margin-left:2px;white-space:nowrap" title="Create a new page">＋ New page</button><button type="button" id="pbnewpost" class="pbbtn ghost" style="margin-left:2px;white-space:nowrap" title="Create a new blog post">＋ New post</button>
    <div class="pbdevs">
      <button type="button" class="pbdev on" data-w="0" title="Desktop"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/></svg></button>
      <button type="button" class="pbdev" data-w="800" title="Tablet"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="3" width="14" height="18" rx="2"/></svg></button>
      <button type="button" class="pbdev" data-w="400" title="Mobile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="7" y="2" width="10" height="20" rx="2"/></svg></button>
    </div>
    <div class="pbright">
      <a class="pbbtn ghost" href="<?php echo esc_url($view); ?>" target="_blank">View ↗</a>
      <button type="submit" class="pbbtn save">Save changes</button>
      <button type="submit" form="pblogout" class="pbbtn ghost">Log out</button>
    </div>
  </div>
  <div class="pbmobtabs"><button type="button" class="pbmt on" data-mob="preview">&#128065; Preview</button><button type="button" class="pbmt" data-mob="fields">&#9998; Edit fields</button></div>
  <div class="pbmain">
    <div class="pbpanel">
      <?php echo $fl; ?>
      <div class="pbhint"><b>How to edit &mdash; 3 steps:</b><br>&#9312; Pick a page at the top. &nbsp;&#9313; Open a section below and change its words or image. &nbsp;&#9314; Press the red <b>Save changes</b> button. Your page updates right away.</div>
      <?php foreach ($schema as $sec): ?>
        <details class="pbgroup" open>
          <summary><?php echo esc_html($sec['t']); ?></summary>
          <div class="pbg-body">
          <?php foreach ($sec['f'] as $f): $k=$f['k']; $val=isset($c[$k])?$c[$k]:''; ?>
            <label class="pbl"><?php echo esc_html($f['l']); ?></label>
            <?php if (!empty($f['rich'])): ?>
              <div class="ib-quill-host"></div><textarea name="f[<?php echo esc_attr($k); ?>]" class="ib-quill-src" style="display:none"><?php echo esc_textarea($val); ?></textarea>
            <?php elseif ($f['type']==='textarea'): ?>
              <textarea name="f[<?php echo esc_attr($k); ?>]"><?php echo esc_textarea($val); ?></textarea>
            <?php elseif ($f['type']==='image'): ?>
              <?php if($val) echo '<img class="preview" src="'.esc_url($val).'">'; ?>
              <input type="text" name="f[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($val); ?>" placeholder="Image URL">
              <input class="file" type="file" name="up_<?php echo esc_attr($k); ?>" accept="image/*">
            <?php else: ?>
              <input type="text" name="f[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($val); ?>">
            <?php endif; ?>
          <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
      <?php if($is_post) echo self::post_fields_panel((int)substr($key,5),$c); ?>
      <?php if(!$is_home) echo self::block_editor($key); ?>
      <?php if(!$is_home) echo self::page_manager_panel($key,$pages,$csrf); ?>
      <?php echo self::theme_panel($th,$key,$csrf); ?>
      <?php echo self::menu_panel($csrf); ?>
      <?php echo self::revisions_panel($key,$csrf); ?>
      <?php if($is_home): ?>
        <details class="pbgroup"><summary>Login &amp; security</summary><div class="pbg-body">
          <label class="pbl">Login email</label>
          <input type="email" name="email" value="<?php echo esc_attr($sess['email']); ?>" form="pbcreds">
          <label class="pbl">New password (min 8 — blank to keep)</label>
          <input type="password" name="password" autocomplete="new-password" form="pbcreds">
          <div style="margin-top:10px"><button type="submit" form="pbcreds" class="pbbtn save" style="background:var(--navy)">Update login</button></div>
        </div></details>
      <?php endif; ?>
    </div>
    <div class="pbcanvas">
      <div class="pbframe" id="pbframe"><iframe id="pbpv" src="<?php echo esc_url($pvsrc); ?>"></iframe></div>
    </div>
  </div>
</form>
<form id="pblogout" method="post"><input type="hidden" name="impacter_action" value="logout"></form>
<form id="pbnewform" method="post"><input type="hidden" name="impacter_action" value="newpage"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="title" id="pbnewtitle"></form>
<form id="pbnewpostform" method="post"><input type="hidden" name="impacter_action" value="newpost"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="title" id="pbnewposttitle"></form>
<form id="pbtheme" method="post" enctype="multipart/form-data"><input type="hidden" name="impacter_action" value="theme"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbmenu" method="post"><input type="hidden" name="impacter_action" value="menu"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbdup" method="post"><input type="hidden" name="impacter_action" value="duppage"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbdel" method="post"><input type="hidden" name="impacter_action" value="delpage"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbmeta" method="post"><input type="hidden" name="impacter_action" value="pagemeta"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbstatus" method="post"><input type="hidden" name="impacter_action" value="pagestatus"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbduppost" method="post"><input type="hidden" name="impacter_action" value="duppost"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<form id="pbdelpost" method="post"><input type="hidden" name="impacter_action" value="delpost"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><input type="hidden" name="pk" value="<?php echo esc_attr($key); ?>"></form>
<?php if($is_home): ?><form id="pbcreds" method="post"><input type="hidden" name="impacter_action" value="creds"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"></form><?php endif; ?>
<button type="button" id="imfab" class="imfab" title="Add to page">+</button><div id="imfabmenu" class="imfabmenu"><div class="imfab-h">Add a ready-made section</div><button type="button" data-tpl="hero-navy">Hero section</button><button type="button" data-tpl="cta">Call-to-action band</button><button type="button" data-tpl="features">Feature cards</button><button type="button" data-tpl="stats">Stats / numbers</button><button type="button" data-tpl="imgleft">Image + text</button><button type="button" data-tpl="body">Text section</button><div class="imfab-h">Or a single element</div><button type="button" data-add="heading">Heading</button><button type="button" data-add="text">Text</button><button type="button" data-add="image">Image</button><button type="button" data-add="button">Button</button></div><div id="imsheet" class="imsheet"><div class="imsheet-in"><div class="imsheet-h"><span id="imsheet-l">Edit</span><button type="button" id="imsheet-x" class="pbbtn save">Done</button></div><textarea id="imsheet-t"></textarea><input type="text" id="imsheet-link" placeholder="Link URL (where this button goes)" style="display:none;margin-top:9px"><div id="imsheet-img" style="display:none"><img id="imsheet-prev" style="max-height:120px;border-radius:8px;margin-bottom:8px;display:none"><label class="pbl">Image URL</label><input type="text" id="imsheet-url"><div style="margin-top:10px"><button type="button" id="imsheet-upl" class="pbbtn ghost" style="border-color:var(--navy);color:var(--navy)">Upload a new image</button></div></div></div></div>
<script>
  document.querySelectorAll('.pbdev').forEach(function(b){b.addEventListener('click',function(){
    document.querySelectorAll('.pbdev').forEach(function(x){x.classList.remove('on')});b.classList.add('on');
    var w=b.getAttribute('data-w');document.getElementById('pbframe').style.maxWidth=(w==='0')?'none':(w+'px');
  });});
  var pv=document.getElementById('pbpv'), sheet=document.getElementById('imsheet');
  function openSheet(fk){
    var input=document.querySelector('[name="f['+fk+']"]'); if(!input) return;
    var det=input.closest('details'); if(det) det.open=true;
    var fileInput=document.querySelector('[name="up_'+fk+'"]'), isImg=!!fileInput;
    document.getElementById('imsheet-l').textContent='Edit: '+fk.replace(/_/g,' ');
    var ta=document.getElementById('imsheet-t'), imgw=document.getElementById('imsheet-img'), url=document.getElementById('imsheet-url'), prev=document.getElementById('imsheet-prev'), upl=document.getElementById('imsheet-upl');
    function push(v){ try{ pv.contentWindow.postMessage({imed:'update',fk:fk,val:v},'*'); }catch(e){} }
    if(isImg){
      ta.style.display='none'; imgw.style.display='block'; document.getElementById('imsheet-link').style.display='none';
      url.value=input.value||''; prev.src=input.value||''; prev.style.display=input.value?'block':'none';
      url.oninput=function(){ input.value=url.value; prev.src=url.value; prev.style.display=url.value?'block':'none'; push(url.value); };
      upl.onclick=function(){ if(fileInput) fileInput.click(); };
      if(fileInput) fileInput.onchange=function(){ if(fileInput.files&&fileInput.files[0]){ var u=URL.createObjectURL(fileInput.files[0]); prev.src=u; prev.style.display='block'; push(u); } };
    } else {
      imgw.style.display='none'; ta.style.display='block'; ta.value=input.value||'';
      ta.oninput=function(){ input.value=ta.value; push(ta.value); };
      var link=document.getElementById('imsheet-link'); var urlF=document.querySelector('[name="f['+fk+'_url]"]');
      if(urlF){ link.style.display='block'; link.value=urlF.value||''; link.oninput=function(){ urlF.value=link.value; }; } else { link.style.display='none'; }
    }
    sheet.classList.add('on'); if(!isImg) setTimeout(function(){ta.focus();},60);
  }
  window.addEventListener('message',function(ev){ var d=ev.data||{}; if(d.imed==='edit') openSheet(d.fk); });
  document.getElementById('imsheet-x').onclick=function(){ sheet.classList.remove('on'); try{pv.contentWindow.postMessage({imed:'blur'},'*');}catch(e){} };
  (function(){
    var pbform=document.getElementById('pbform'); if(!pbform||!pv) return;
    var t=null,ready=false,serializing=false,ctrl=null,seq=0;
    setTimeout(function(){ready=true;},2000);
    var ind=document.createElement('div'); ind.id='ibsaveind'; document.body.appendChild(ind);
    function setInd(x){ind.textContent=x;ind.style.opacity=x?'1':'0';if(x==='Saved \u2713')setTimeout(function(){if(ind.textContent==='Saved \u2713')ind.style.opacity='0';},1600);}
    function reloadPreview(){try{var y=0;try{y=(pv.contentWindow&&pv.contentWindow.scrollY)||0;}catch(e){}var base=pv.src.split('#')[0].replace(/([?&])_pv=\d+/,'$1').replace(/[?&]+$/,'');var sep=base.indexOf('?')>-1?'&':'?';pv.addEventListener('load',function onl(){pv.removeEventListener('load',onl);try{pv.contentWindow.scrollTo(0,y);}catch(e){}});pv.src=base+sep+'_pv='+Date.now();}catch(e){try{pv.src=pv.src;}catch(e2){}}}
    function triggerSerialize(){serializing=true;try{if(pbform.requestSubmit)pbform.requestSubmit();else pbform.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}));}catch(e){}serializing=false;}
    function doSave(){if(t){clearTimeout(t);t=null;}triggerSerialize();var fd;try{fd=new FormData(pbform);}catch(e){return;}fd.append('_autosave','1');if(ctrl){try{ctrl.abort();}catch(x){}}ctrl=new AbortController();var mine=++seq;setInd('Saving\u2026');fetch(location.href,{method:'POST',body:fd,credentials:'same-origin',signal:ctrl.signal}).then(function(){if(mine!==seq)return;ctrl=null;setInd('Saved \u2713');reloadPreview();},function(){if(mine===seq){ctrl=null;setInd('');}});}
    pbform.addEventListener('submit',function(e){e.preventDefault();if(serializing)return;setTimeout(doSave,0);},false);
    function schedule(){if(!ready)return;if(t)clearTimeout(t);t=setTimeout(doSave,1200);}
    pbform.addEventListener('input',schedule,true);
    pbform.addEventListener('change',schedule,true);
  })();
  document.querySelectorAll('.pbmt').forEach(function(b){b.onclick=function(){document.querySelectorAll('.pbmt').forEach(function(x){x.classList.remove('on');});b.classList.add('on');document.body.classList.toggle('pbfields',b.getAttribute('data-mob')==='fields');};});
  (function(){var fab=document.getElementById('imfab'),fm=document.getElementById('imfabmenu');if(!fab)return;fab.onclick=function(e){e.stopPropagation();fm.classList.toggle('on');};document.addEventListener('click',function(e){if(!e.target.closest('#imfabmenu')&&e.target!==fab)fm.classList.remove('on');});fm.querySelectorAll('button').forEach(function(bn){bn.onclick=function(){var tp=bn.getAttribute('data-tpl'),ad=bn.getAttribute('data-add');var tr=tp?document.querySelector('.ib-tplbtn[data-tpl="'+tp+'"]'):document.querySelector('.ib-addbtn[data-t="'+ad+'"]');if(tr)tr.click();fm.classList.remove('on');var f=document.getElementById('pbform');if(f){ if(f.requestSubmit) f.requestSubmit(); else f.submit(); }};});})();
  (function(){var nb=document.getElementById('pbnew');if(nb)nb.onclick=function(){var t=prompt('Name your new page (e.g. Our Team):');if(t&&t.trim()){document.getElementById('pbnewtitle').value=t.trim();document.getElementById('pbnewform').submit();}};})();
  (function(){var nb=document.getElementById('pbnewpost');if(nb)nb.onclick=function(){var t=prompt('Title of your new blog post:');if(t&&t.trim()){document.getElementById('pbnewposttitle').value=t.trim();document.getElementById('pbnewpostform').submit();}};})();
  (function(){document.querySelectorAll('.pbrev-btn').forEach(function(b){b.addEventListener('click',function(){if(!confirm('Restore this older version? Your current version is kept in history too.'))return;var f=document.createElement('form');f.method='post';f.action=location.href;f.style.display='none';[['impacter_action','restore'],['csrf',b.getAttribute('data-csrf')],['pk',b.getAttribute('data-pk')],['ri',b.getAttribute('data-ri')]].forEach(function(p){var i=document.createElement('input');i.type='hidden';i.name=p[0];i.value=p[1];f.appendChild(i);});document.body.appendChild(f);f.submit();});});})();
</script>
</body></html>
        <?php
        return ob_get_clean();
    }

    /* ================= MULTI-PAGE ENGINE ================= */

    const GLOBAL_OPT = 'impacter_cms_global';
    const CPREFIX = 'impacter_cms_c_';   // per-page content option prefix (generic pages)

    public static function logos() {
        $g = get_option(self::GLOBAL_OPT, []);
        if (!is_array($g)) $g = [];
        return [
            'brand_logo'       => !empty($g['brand_logo']) ? $g['brand_logo'] : 'https://impactersolutions.com/wp-content/uploads/2026/07/impacter-logo.png',
            'brand_logo_white' => !empty($g['brand_logo_white']) ? $g['brand_logo_white'] : 'https://impactersolutions.com/wp-content/uploads/2026/07/impacter-logo-white.png',
            'favicon'          => !empty($g['favicon']) ? $g['favicon'] : '',
        ];
    }

    public static function theme(){ $t=get_option('impacter_cms_theme',[]); return is_array($t)?$t:[]; }
    public static function theme_css(){
        $t=self::theme(); $vars='';
        foreach(['navy'=>'--navy','red'=>'--red','gold'=>'--gold'] as $k=>$v){ if(!empty($t[$k])&&preg_match('/^#[0-9a-fA-F]{3,8}$/',$t[$k])) $vars.=$v.':'.$t[$k].';'; }
        $css=$vars?':root{'.$vars.'}':'';
        $hmap=['fraunces'=>'Fraunces','playfair'=>'"Playfair Display"','poppins'=>'Poppins','merriweather'=>'Merriweather'];
        $bmap=['inter'=>'Inter','roboto'=>'Roboto','opensans'=>'"Open Sans"','lato'=>'Lato'];
        if(isset($hmap[$t['hfont']??''])) $css.='.ib-h,.g-hero h1,.g-h2,h1,h2,h3,h4,.ib-card h4,.ib-plan h4,.ib-tst-q,.ib-acc summary{font-family:'.$hmap[$t['hfont']].',Georgia,serif}';
        if(isset($bmap[$t['bfont']??''])) $css.='body{font-family:'.$bmap[$t['bfont']].',system-ui,sans-serif}';
        return $css?'<style>'.$css.'</style>':'';
    }
    public static function theme_fonts_link(){
        $t=self::theme(); $fams=[];
        $hmap=['playfair'=>'Playfair+Display:wght@500;600;700','poppins'=>'Poppins:wght@500;600;700','merriweather'=>'Merriweather:wght@400;700'];
        $bmap=['roboto'=>'Roboto:wght@400;500;700','opensans'=>'Open+Sans:wght@400;600;700','lato'=>'Lato:wght@400;700'];
        if(isset($hmap[$t['hfont']??''])) $fams[]=$hmap[$t['hfont']];
        if(isset($bmap[$t['bfont']??''])) $fams[]=$bmap[$t['bfont']];
        return $fams?'<link href="https://fonts.googleapis.com/css2?family='.implode('&family=',$fams).'&display=swap" rel="stylesheet">':'';
    }
    public static function theme_panel($th,$key,$csrf){
        $L=self::logos();
        $nav=esc_attr($th['navy']??'#0f235d'); $red=esc_attr($th['red']??'#8b0000'); $gold=esc_attr($th['gold']??'#eab526');
        $hf=$th['hfont']??''; $bf=$th['bfont']??'';
        $ho=function($v,$l)use($hf){return '<option value="'.$v.'"'.($hf===$v?' selected':'').'>'.$l.'</option>';};
        $bo=function($v,$l)use($bf){return '<option value="'.$v.'"'.($bf===$v?' selected':'').'>'.$l.'</option>';};
        ob_start(); ?>
        <details class="pbgroup"><summary>&#127912; Brand &amp; design (whole site)</summary><div class="pbg-body">
          <p class="pbhint">Change your logo, favicon, colours or fonts here once &mdash; every page updates.</p>
          <label class="pbl">Website logo</label>
          <?php if(!empty($L['brand_logo'])) echo '<img class="preview" src="'.esc_url($L['brand_logo']).'" style="background:#0f235d;padding:7px 10px;border-radius:8px;max-height:58px">'; ?>
          <input class="file" type="file" name="logo_up" accept="image/*" form="pbtheme">
          <input type="text" name="logo_url" value="" placeholder="…or paste an image URL" form="pbtheme">
          <label class="pbl">Favicon (browser-tab icon)</label>
          <?php if(!empty($L['favicon'])) echo '<img class="preview" src="'.esc_url($L['favicon']).'" style="max-height:42px">'; ?>
          <input class="file" type="file" name="fav_up" accept="image/*" form="pbtheme">
          <input type="text" name="fav_url" value="" placeholder="…or paste an image URL" form="pbtheme">
          <hr style="margin:16px 0;border:0;border-top:1px solid var(--line)">
          <div class="ib-set ib-colorrow">
            <label class="pbl">Primary <input type="color" name="navy" value="<?php echo $nav; ?>" form="pbtheme"></label>
            <label class="pbl">Accent <input type="color" name="red" value="<?php echo $red; ?>" form="pbtheme"></label>
            <label class="pbl">Highlight <input type="color" name="gold" value="<?php echo $gold; ?>" form="pbtheme"></label>
          </div>
          <label class="pbl">Heading font</label>
          <select name="hfont" form="pbtheme"><?php echo $ho('','Default (Poppins)').$ho('fraunces','Fraunces').$ho('playfair','Playfair Display').$ho('poppins','Poppins').$ho('merriweather','Merriweather'); ?></select>
          <label class="pbl">Body font</label>
          <select name="bfont" form="pbtheme"><?php echo $bo('','Default (Inter)').$bo('inter','Inter').$bo('roboto','Roboto').$bo('opensans','Open Sans').$bo('lato','Lato'); ?></select>
          <div style="margin-top:12px"><button type="submit" form="pbtheme" class="pbbtn save" style="background:var(--navy)">Apply to whole site</button></div>
        </div></details>
        <?php return ob_get_clean();
    }

    public static function page_manager_panel($key,$pages,$csrf){
        if(!isset($pages[$key])) return '';
        $is_user=!empty($pages[$key]['user']); $pg=$pages[$key];
        $reg=get_option('impacter_cms_registry',[]); $pid=(is_array($reg)&&isset($reg[$key]))?(int)$reg[$key]:0; $st=$pid?get_post_status($pid):'publish';
        ob_start(); ?>
        <details class="pbgroup"><summary>&#9881; Page settings &amp; actions</summary><div class="pbg-body">
          <?php if($is_user): ?>
            <label class="pbl">Page name</label><input type="text" name="ptitle" value="<?php echo esc_attr($pg['title']); ?>" form="pbmeta">
            <label class="pbl">URL slug (the web address)</label><input type="text" name="pslug" value="<?php echo esc_attr($pg['slug']); ?>" form="pbmeta">
            <div style="margin-top:10px"><button type="submit" form="pbmeta" class="pbbtn save" style="background:var(--navy)">Save page settings</button></div>
            <label class="pbl">Visibility</label>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><span style="font-size:12.5px;font-weight:700;color:<?php echo $st==='publish'?'#1c6b39':'#a15c00'; ?>"><?php echo $st==='publish'?'&#9679; Published (visible)':'&#9675; Hidden (draft)'; ?></span>
            <button type="submit" form="pbstatus" name="status" value="<?php echo $st==='publish'?'draft':'publish'; ?>" class="pbbtn ghost" style="padding:6px 12px"><?php echo $st==='publish'?'Hide from visitors':'Publish now'; ?></button></div>
            <hr style="margin:16px 0;border:0;border-top:1px solid var(--line)">
          <?php else: ?>
            <p class="pbhint">This is a core site page. You can duplicate it; core pages can&rsquo;t be renamed or deleted here.</p>
          <?php endif; ?>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="submit" form="pbdup" class="pbbtn ghost" style="border-color:var(--navy);color:var(--navy)">&#10697; Duplicate this page</button>
            <?php if($is_user): ?><button type="submit" form="pbdel" class="pbbtn ghost" style="border-color:var(--red);color:var(--red)" onclick="return confirm('Delete this page for good? This cannot be undone.')">&#128465; Delete this page</button><?php endif; ?>
          </div>
        </div></details>
        <?php return ob_get_clean();
    }

    public static function revisions_panel($pk,$csrf){
        $rev=get_option('impacter_cms_rev_'.$pk,[]); if(!is_array($rev)||!$rev) return '';
        ob_start(); ?>
        <details class="pbgroup"><summary>&#8635; Version history (undo a save)</summary><div class="pbg-body">
          <p class="pbhint">Each time you Save, the previous version is kept here. Restore one if a change went wrong.</p>
          <?php foreach($rev as $i=>$r): if($i>5) break; ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid var(--line)">
              <span style="font-size:12px;color:var(--muted)"><?php echo esc_html(human_time_diff($r['t'])); ?> ago</span>
              <button type="button" class="pbbtn ghost pbrev-btn" data-ri="<?php echo (int)$i; ?>" data-csrf="<?php echo esc_attr($csrf); ?>" data-pk="<?php echo esc_attr($pk); ?>" style="border-color:var(--navy);color:var(--navy);padding:6px 12px">Restore</button>
            </div>
          <?php endforeach; ?>
        </div></details>
        <?php return ob_get_clean();
    }

    public static function menu_data(){
        $m=get_option('impacter_cms_menu',null); if(!is_array($m)) $m=[];
        if(empty($m['items'])||!is_array($m['items'])){ $m['items']=[
            ['label'=>'About','url'=>home_url('/v2/about/')],
            ['label'=>'Services','url'=>home_url('/v2/services/')],
            ['label'=>'Work With Us','url'=>home_url('/v2/work-with-us/')],
            ['label'=>'Insights','url'=>home_url('/v2/insights/')],
            ['label'=>'Contact','url'=>home_url('/v2/contact/')],
        ]; }
        if(empty($m['cta_label'])) $m['cta_label']='Book a Discovery Call';
        if(empty($m['cta_url'])) $m['cta_url']=home_url('/v2/contact/');
        return $m;
    }
    public static function nav_html(){ $m=self::menu_data(); $h=''; foreach($m['items'] as $it){ if(empty($it['label']))continue; $lbl=$it['label']; $url=esc_url($it['url']??'#'); if(strcasecmp(trim($lbl),'About')===0){ $h.='<span class="nav-hassub"><a href="'.$url.'">'.esc_html($lbl).' &#9662;</a><span class="nav-sub"><a href="'.esc_url(home_url('/v2/about/')).'">Who We Are</a><a href="'.esc_url(home_url('/v2/directors/')).'">Board &amp; Directors</a><a href="'.esc_url(home_url('/v2/team/')).'">Our Team</a></span></span>'; } else { $h.='<a href="'.$url.'">'.esc_html($lbl).'</a>'; } } return $h; }
    public static function cta_html($extra=''){ $m=self::menu_data(); if(trim($m['cta_label'])==='') return ''; return '<a class="btn btn-primary" href="'.esc_url($m['cta_url']).'"'.($extra?' '.$extra:'').'>'.esc_html($m['cta_label']).'</a>'; }
    public static function menu_panel($csrf){
        $m=self::menu_data(); $lines=''; foreach($m['items'] as $it){ $lines.=($it['label']??'').' | '.($it['url']??'')."\n"; }
        ob_start(); ?>
        <details class="pbgroup"><summary>&#9776; Menu &amp; navigation (whole site)</summary><div class="pbg-body">
          <p class="pbhint">One menu item per line as <b>Label | link</b>. This is the top menu on every page &mdash; add, remove, or reorder lines. Paste any page address as the link.</p>
          <textarea name="menu_items" form="pbmenu" style="min-height:135px;font-size:13px"><?php echo esc_textarea(rtrim($lines)); ?></textarea>
          <label class="pbl">Header button label</label><input type="text" name="cta_label" value="<?php echo esc_attr($m['cta_label']); ?>" form="pbmenu">
          <label class="pbl">Header button link</label><input type="text" name="cta_url" value="<?php echo esc_attr($m['cta_url']); ?>" form="pbmenu">
          <div style="margin-top:12px"><button type="submit" form="pbmenu" class="pbbtn save" style="background:var(--navy)">Save menu</button></div>
        </div></details>
        <?php return ob_get_clean();
    }

    public static function page_templates(){
        $NV="#0f235d"; $GD="#eab526"; $MR="#8b0000"; $OW="#f5f5f5"; $WH="#ffffff"; $IK="#16203a";
        $H=function($t,$sz="h2",$al="left"){ return ["type"=>"heading","size"=>$sz,"align"=>$al,"text"=>$t]; };
        $T=function($t,$al="left"){ return ["type"=>"text","align"=>$al,"text"=>$t]; };
        $B=function($l,$st="primary",$al="left"){ return ["type"=>"button","label"=>$l,"url"=>"#","style"=>$st,"align"=>$al]; };
        $SEC=function($bg,$col,$pad,$kids,$extra=[]){ return array_merge(["type"=>"section","bg"=>$bg,"color"=>$col,"pad"=>$pad,"children"=>$kids],$extra); };
        $pages=[
          ["name"=>"Service detail","desc"=>"Hero, value, features, stats, CTA",
           "blocks"=>[
             $SEC($NV,$WH,"l",[$H("Nutrition-Led Product Innovation","h2","center"),$T("Improve your food products through nutrition-led formulation, fortification, and clearer claims, so they sell better and earn buyer trust.","center"),$B("Request a Product Review","gold","center")]),
             $H("What you get","h2","center"),
             ["type"=>"cards","cols"=>3,"items"=>[["title"=>"Product nutrition review","text"=>"A clear read on where your product stands and how to strengthen it."],["title"=>"Formulation feedback","text"=>"Practical ingredient and fortification options that fit your budget."],["title"=>"Labelling and claims","text"=>"Claims that are credible, compliant, and trusted by buyers."]]],
             $SEC($MR,$WH,"m",[["type"=>"stats","items"=>[["num"=>"20+","label"=>"Years experience"],["num"=>"6","label"=>"Advisory lanes"],["num"=>"SDG2","label"=>"Aligned"]]]]),
             $SEC($OW,$IK,"m",[$H("Ready to strengthen your product?","h3","center"),$B("Book a Discovery Call","primary","center")])
           ]],
          ["name"=>"About / story","desc"=>"Belief, story, values, quote, CTA",
           "blocks"=>[
             $SEC($OW,$IK,"l",[["type"=>"heading","size"=>"h2","align"=>"center","text"=>"Building stronger African food businesses"],$T("We exist to close the gap between business growth and nutrition outcomes, so food companies grow while diets get healthier.","center")]),
             ["type"=>"columns","cols"=>2,"children"=>[$H("Why we exist","h3"),$T("African food businesses often grow without a nutrition strategy, credible claims, or strong positioning. We help fix that.")]],
             $H("What we stand for","h2","center"),
             ["type"=>"iconlist","items"=>[["icon"=>"🌱","text"=>"Nutrition as business value, not charity language."],["icon"=>"✅","text"=>"Credible food claims that buyers trust."],["icon"=>"📈","text"=>"Profitable, nutritious food that competes."]]],
             ["type"=>"testimonial","align"=>"center","quote"=>"The goal is not to look polished on paper. It is to help businesses work better, sell better, and contribute to healthier food systems.","name"=>"Dr. Maryam Habib","role"=>"Founder and CEO"],
             $SEC($NV,$WH,"m",[$H("Partner with Impacter","h3","center"),$B("Work With Us","gold","center")])
           ]],
          ["name"=>"Landing / lead-gen","desc"=>"Bold hero, benefits, proof, form",
           "blocks"=>[
             $SEC($NV,$WH,"l",[$H("Turn nutrition into your competitive advantage","h2","center"),$T("A focused advisory partner for African agrifood SMEs that want nutrition, profit, and market relevance to work together.","center"),$B("Get Started","gold","center")]),
             ["type"=>"columns","cols"=>3,"children"=>[$T("Stronger product value"),$T("Better buyer trust"),$T("Investment readiness")]],
             ["type"=>"testimonial","align"=>"center","quote"=>"They helped us find the one nutrition story that finally made buyers pay attention.","name"=>"Founder","role"=>"Packaged foods SME"],
             $SEC($OW,$IK,"m",[$H("Get the free discovery call","h3","center"),$T("Tell us about your business and we will point you to the fastest win.","center"),["type"=>"form","shortcode"=>"[newsletter]"]])
           ]],
          ["name"=>"Contact","desc"=>"Hero, details, form",
           "blocks"=>[
             $SEC($NV,$WH,"m",[$H("Let us talk","h2","center"),$T("Tell us what you are working on. We reply within two working days.","center")]),
             ["type"=>"columns","cols"=>3,"children"=>[["type"=>"iconlist","items"=>[["icon"=>"✉️","text"=>"hello@impactersolutions.com"]]],["type"=>"iconlist","items"=>[["icon"=>"📞","text"=>"Add your phone number"]]],["type"=>"iconlist","items"=>[["icon"=>"📍","text"=>"Add your address"]]]]],
             $H("Send an enquiry","h3","center"),
             ["type"=>"form","shortcode"=>"[newsletter]"]
           ]],
          ["name"=>"Services overview","desc"=>"Hero, six service cards, how-we-work",
           "blocks"=>[
             $SEC($OW,$IK,"l",[$H("Services that make nutrition work for your business","h2","center"),$T("Six focused advisory lanes for food businesses and ecosystem actors.","center")]),
             ["type"=>"cards","cols"=>3,"items"=>[["title"=>"Product Innovation","text"=>"Reformulation, fortification, clearer claims."],["title"=>"Market Access","text"=>"Institutional, donor-linked, and retail pathways."],["title"=>"Investment Readiness","text"=>"Metrics, pitch narrative, funder language."],["title"=>"Food Safety and Claims","text"=>"Compliance, labelling, buyer trust."],["title"=>"Capacity Building","text"=>"Training for owners, teams, and BDSPs."],["title"=>"Policy and Ecosystem","text"=>"Advisory for donors, investors, and government."]]],
             $SEC($NV,$WH,"m",[$H("Not sure where to start?","h3","center"),$B("Book a Discovery Call","gold","center")])
           ]],
          ["name"=>"Product / offer","desc"=>"Image+text, features, pricing, FAQ",
           "blocks"=>[
             $SEC($OW,$IK,"m",[["type"=>"image","url"=>"","width"=>"full","align"=>"center"],$H("A clear offer headline","h3"),$T("Describe the offer, who it is for, and the result it delivers."),$B("Start now","primary")],["layout"=>"split-left"]),
             $H("What is included","h2","center"),
             ["type"=>"iconlist","items"=>[["icon"=>"✅","text"=>"Deliverable one explained simply."],["icon"=>"✅","text"=>"Deliverable two explained simply."],["icon"=>"✅","text"=>"Deliverable three explained simply."]]],
             ["type"=>"pricing","plans"=>[["name"=>"Starter","price"=>"Contact us","features"=>["Initial review","Priority actions"],"cta"=>"Choose","url"=>"#"],["name"=>"Growth","price"=>"Contact us","features"=>["Everything in Starter","Full roadmap","Follow-up"],"cta"=>"Choose","url"=>"#","featured"=>1]]],
             ["type"=>"accordion","items"=>[["q"=>"How long does it take?","a"=>"Most engagements run two to six weeks."],["q"=>"Do you work remotely?","a"=>"Yes, across Nigeria and the wider continent."]]]
           ]],
          ["name"=>"Portfolio / work","desc"=>"Hero, gallery, result cards",
           "blocks"=>[
             $SEC($NV,$WH,"m",[$H("Selected work","h2","center"),$T("A look at the businesses and programmes we have strengthened.","center")]),
             ["type"=>"gallery","cols"=>3,"images"=>[]],
             ["type"=>"cards","cols"=>2,"items"=>[["title"=>"Case one","text"=>"Short result-led summary of the outcome."],["title"=>"Case two","text"=>"Short result-led summary of the outcome."]]],
             $SEC($OW,$IK,"m",[$B("Work With Us","primary","center")])
           ]],
          ["name"=>"Team","desc"=>"Hero, member cards, values",
           "blocks"=>[
             $SEC($OW,$IK,"l",[$H("The people behind Impacter","h2","center"),$T("Expertise across nutrition, food systems, policy, and business strategy.","center")]),
             ["type"=>"cards","cols"=>3,"items"=>[["title"=>"Name, role","text"=>"One line on their focus and strength."],["title"=>"Name, role","text"=>"One line on their focus and strength."],["title"=>"Name, role","text"=>"One line on their focus and strength."]]],
             $SEC($NV,$WH,"m",[$H("Want to collaborate?","h3","center"),$B("Get in touch","gold","center")])
           ]],
          ["name"=>"FAQ / help","desc"=>"Hero, accordion, CTA",
           "blocks"=>[
             $SEC($NV,$WH,"m",[$H("Frequently asked questions","h2","center"),$T("Everything you might want to know before reaching out.","center")]),
             ["type"=>"accordion","items"=>[["q"=>"Who do you work with?","a"=>"Agrifood SMEs, donors, investors, and government actors."],["q"=>"What does it cost?","a"=>"It depends on scope. Book a call and we will guide you."],["q"=>"How do we start?","a"=>"With a short discovery call to find your fastest win."]]],
             $SEC($OW,$IK,"m",[$B("Still have questions? Contact us","primary","center")])
           ]],
          ["name"=>"Program / event","desc"=>"Hero, agenda tabs, CTA",
           "blocks"=>[
             $SEC($MR,$WH,"l",[$H("Nutrition-informed business training","h2","center"),$T("A practical programme that connects nutrition decisions to business decisions.","center"),$B("Reserve a place","gold","center")]),
             ["type"=>"tabs","items"=>[["title"=>"Day 1","text"=>"Nutrition as product value and market advantage."],["title"=>"Day 2","text"=>"Claims, labelling, and buyer trust."],["title"=>"Day 3","text"=>"Investment readiness and growth planning."]]],
             $SEC($OW,$IK,"m",[$H("Bring this to your team","h3","center"),$B("Request training support","primary","center")])
           ]]
        ];
        $articles=[
          ["name"=>"Standard article","desc"=>"Intro, sections, takeaway box",
           "blocks"=>[
             $H("How nutrition can make your food product more profitable","h2"),
             $T("Start with the real business problem your reader faces, then show how nutrition strengthens value, trust, and pricing."),
             $H("1. Lead with the claim you can defend","h3"),
             $T("Pick one nutrient story that is true, provable, and relevant to your buyer, and build your positioning around it."),
             $H("2. Make the label do the selling","h3"),
             $T("A clear, compliant label is one of your cheapest and most powerful marketing assets."),
             $SEC($OW,$IK,"m",[$H("What agrifood founders can do now","h3"),["type"=>"iconlist","items"=>[["icon"=>"1","text"=>"Audit your current claims for accuracy."],["icon"=>"2","text"=>"Choose one nutrient story to lead with."],["icon"=>"3","text"=>"Review your label for trust and compliance."]]]]),
             $B("Work with Impacter","primary")
           ]],
          ["name"=>"Listicle","desc"=>"Intro then numbered points",
           "blocks"=>[
             $H("5 nutrition moves that help African food SMEs grow","h2"),
             $T("Practical, low-cost moves you can start this quarter."),
             ["type"=>"iconlist","items"=>[["icon"=>"1","text"=>"Fix the claim before you fix the packaging."],["icon"=>"2","text"=>"Protect nutrients through better processing."],["icon"=>"3","text"=>"Target buyers who value nutrition."],["icon"=>"4","text"=>"Translate nutrition into investor language."],["icon"=>"5","text"=>"Train your team to think nutrition-first."]]],
             $B("Get the full guide","primary")
           ]],
          ["name"=>"How-to guide","desc"=>"Intro, steps, CTA",
           "blocks"=>[
             $H("How to get your food product investment-ready","h2"),
             $T("A simple, repeatable path from good product to fundable business."),
             ["type"=>"accordion","items"=>[["q"=>"Step 1: Define your nutrition impact","a"=>"State the specific nutrition value your product delivers, in plain numbers."],["q"=>"Step 2: Translate it into funder language","a"=>"Connect nutrition impact to reach, market, and returns."],["q"=>"Step 3: Build the readiness pack","a"=>"Pitch story, metric table, and partnership brief."]]],
             $B("Review your readiness","primary")
           ]],
          ["name"=>"Case study","desc"=>"Challenge, solution, result",
           "blocks"=>[
             $H("Case study: from unclear claims to trusted brand","h2"),
             $H("The challenge","h3"),$T("The business was growing but buyers did not trust its nutrition claims."),
             $H("What we did","h3"),$T("We reviewed the claims, fixed the label, and built a credible nutrient story."),
             $SEC($NV,$WH,"m",[["type"=>"stats","items"=>[["num"=>"3x","label"=>"Buyer enquiries"],["num"=>"2 wks","label"=>"To relaunch"],["num"=>"100%","label"=>"Compliant claims"]]]]),
             $B("Get a similar result","gold")
           ]],
          ["name"=>"Interview / Q&A","desc"=>"Intro then Q&A accordion",
           "blocks"=>[
             $H("In conversation: nutrition as a growth strategy","h2"),
             $T("A short Q&A on why nutrition belongs in the boardroom, not just the lab."),
             ["type"=>"accordion","items"=>[["q"=>"Why should a founder care about nutrition?","a"=>"Because it shapes value, trust, pricing, and access to better markets."],["q"=>"Where do most businesses go wrong?","a"=>"They treat nutrition as a label add-on instead of a strategy."]]],
             $B("Read more insights","primary")
           ]],
          ["name"=>"Founder note","desc"=>"Quote-led personal reflection",
           "blocks"=>[
             $H("A note from the founder","h2"),
             ["type"=>"testimonial","quote"=>"Healthy food systems will be built by profitable businesses, not by good intentions alone.","name"=>"Dr. Maryam Habib","role"=>"Founder and CEO"],
             $T("Share the field lesson or observation behind this belief, in a few honest paragraphs."),
             $T("Close with what it means for the founders reading this."),
             $B("Work with Impacter","primary")
           ]],
          ["name"=>"Data / research","desc"=>"Intro, stats, takeaways",
           "blocks"=>[
             $H("What the numbers say about nutrition and SME growth","h2"),
             $T("A short read on the data behind nutrition-informed business growth."),
             $SEC($MR,$WH,"m",[["type"=>"stats","items"=>[["num"=>"70%","label"=>"Grow without a nutrition strategy"],["num"=>"2x","label"=>"Trust from credible claims"],["num"=>"SDG2","label"=>"Directly relevant"]]]]),
             $T("Explain what each number means for a food business owner."),
             $B("Discuss your numbers","primary")
           ]],
          ["name"=>"Announcement","desc"=>"Image, body, CTA",
           "blocks"=>[
             $H("Announcing: our new advisory lane","h2"),
             ["type"=>"image","url"=>"","width"=>"full","align"=>"center"],
             $T("Say what is new, who it helps, and why it matters, in a short and clear way."),
             $B("Learn more","primary")
           ]],
          ["name"=>"Comparison","desc"=>"Intro then comparison table",
           "blocks"=>[
             $H("Which support path is right for your business?","h2"),
             $T("A quick way to see where you fit."),
             ["type"=>"pricing","plans"=>[["name"=>"For SMEs","price"=>"Advisory","features"=>["Product review","Market readiness","Growth advisory"],"cta"=>"Start here","url"=>"#"],["name"=>"For funders","price"=>"Partnership","features"=>["Programme design","SME diagnostics","Nutrition integration"],"cta"=>"Partner with us","url"=>"#","featured"=>1]]],
             $B("Book a Discovery Call","primary")
           ]],
          ["name"=>"Checklist / resource","desc"=>"Intro then checklist",
           "blocks"=>[
             $H("The nutrition-forward product checklist","h2"),
             $T("Run through this before your next product launch."),
             ["type"=>"iconlist","items"=>[["icon"=>"☑️","text"=>"My main claim is accurate and provable."],["icon"=>"☑️","text"=>"My label is clear and compliant."],["icon"=>"☑️","text"=>"My target buyer values nutrition."],["icon"=>"☑️","text"=>"I can explain my nutrition impact in numbers."]]],
             $B("Get the full checklist","primary")
           ]]
        ];
        return ["pages"=>$pages,"articles"=>$articles];
    }

    public static function cms_posts(){
        $q=new WP_Query(['post_type'=>'post','post_status'=>['publish','draft','pending'],'posts_per_page'=>100,'meta_key'=>'_impacter_cms_post','meta_value'=>'1','orderby'=>'modified','order'=>'DESC','no_found_rows'=>true]);
        $out=[]; foreach($q->posts as $p){ $out[$p->ID]=get_the_title($p->ID).($p->post_status!=='publish'?' (draft)':''); } wp_reset_postdata(); return $out;
    }
    public static function post_fields_panel($post_id,$c){
        $p=get_post($post_id); $status=$p?$p->post_status:'draft';
        $thumb=get_the_post_thumbnail_url($post_id,'medium'); if(!$thumb && !empty($c['featured'])) $thumb=$c['featured'];
        $cats=get_categories(['hide_empty'=>false]); $cur=wp_get_post_categories($post_id); $curcat=$cur?$cur[0]:0;
        ob_start(); ?>
        <details class="pbgroup" open><summary>&#128221; Article settings</summary><div class="pbg-body">
          <label class="pbl">Article title</label><input type="text" name="post_title" value="<?php echo esc_attr(get_the_title($post_id)); ?>">
          <label class="pbl">Status</label><select name="post_status"><option value="publish"<?php selected($status,'publish'); ?>>Published (visible)</option><option value="draft"<?php selected($status,'draft'); ?>>Draft (hidden)</option></select>
          <label class="pbl">Category</label><select name="post_cat"><option value="0">&mdash; none &mdash;</option><?php foreach($cats as $cat){ echo '<option value="'.$cat->term_id.'"'.selected($curcat,$cat->term_id,false).'>'.esc_html($cat->name).'</option>'; } ?></select>
          <label class="pbl">Featured image</label>
          <?php if($thumb) echo '<img class="preview" src="'.esc_url($thumb).'">'; ?>
          <input class="file" type="file" name="up_featured" accept="image/*">
          <input type="text" name="featured_url" value="" placeholder="…or paste an image URL">
          <label class="pbl">SEO title</label><input type="text" name="f[meta_title]" value="<?php echo esc_attr($c['meta_title']??''); ?>">
          <label class="pbl">SEO description</label><textarea name="f[meta_desc]"><?php echo esc_textarea($c['meta_desc']??''); ?></textarea>
          <p class="pbhint" style="margin-top:10px">To rename: change the title above and press Save changes.</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px"><button type="submit" form="pbduppost" class="pbbtn ghost" style="border-color:var(--navy);color:var(--navy)">&#10697; Duplicate this post</button><button type="submit" form="pbdelpost" class="pbbtn ghost" style="border-color:var(--red);color:var(--red)" onclick="return confirm('Delete this post for good? This cannot be undone.')">&#128465; Delete this post</button></div>
        </div></details>
        <?php return ob_get_clean();
    }

    // registry of managed pages: key => [title, slug, type, parent(optional)]
    public static function pages() {
        $builtin = [
            'about'       => ['title'=>'About',            'slug'=>'about',        'type'=>'generic'],
            'services'    => ['title'=>'Services',         'slug'=>'services',     'type'=>'generic'],
            'svc-product' => ['title'=>'Nutrition-Led Product Innovation',   'slug'=>'nutrition-led-product-innovation',   'type'=>'service','parent'=>'services'],
            'svc-market'  => ['title'=>'Nutrition-Sensitive Market Access',  'slug'=>'nutrition-sensitive-market-access',  'type'=>'service','parent'=>'services'],
            'svc-invest'  => ['title'=>'Nutrition Investment Readiness',     'slug'=>'nutrition-investment-readiness',     'type'=>'service','parent'=>'services'],
            'svc-safety'  => ['title'=>'Food Safety and Regulatory Positioning','slug'=>'food-safety-regulatory-positioning','type'=>'service','parent'=>'services'],
            'svc-capacity'=> ['title'=>'Nutrition Capacity Building',        'slug'=>'nutrition-capacity-building',        'type'=>'service','parent'=>'services'],
            'svc-policy'  => ['title'=>'Policy and Ecosystem Positioning',   'slug'=>'policy-ecosystem-positioning',       'type'=>'service','parent'=>'services'],
            'work'        => ['title'=>'Work With Us',      'slug'=>'work-with-us', 'type'=>'generic'],
            'insights'    => ['title'=>'Insights',          'slug'=>'insights',    'type'=>'generic'],
            'contact'     => ['title'=>'Contact',           'slug'=>'contact',     'type'=>'generic'],
        ];
        $extra=get_option('impacter_cms_userpages',[]);
        if(is_array($extra)){ foreach($extra as $ek=>$ev){ if(is_array($ev)&&!empty($ev['slug'])) $builtin[(string)$ek]=['title'=>($ev['title']??$ek),'slug'=>$ev['slug'],'type'=>'generic','user'=>1]; } }
        return $builtin;
    }

    public static function page_content($key) {
        $saved = get_option(self::CPREFIX . $key, []);
        if (!is_array($saved)) $saved = [];
        return array_merge(self::gen_defaults($key), $saved);
    }

    // ---- generic page schema (editor fields) ----
    public static function gen_schema() {
        return [
            ['t'=>'SEO', 'f'=>[
                ['k'=>'meta_title','l'=>'SEO title','type'=>'text'],
                ['k'=>'meta_desc','l'=>'Meta description','type'=>'textarea'],
            ]],
            ['t'=>'Hero', 'f'=>[
                ['k'=>'hero_eyebrow','l'=>'Eyebrow','type'=>'text'],
                ['k'=>'hero_h1','l'=>'Headline (H1)','type'=>'text'],
                ['k'=>'hero_sub','l'=>'Sub-headline','type'=>'textarea','rich'=>1],
                ['k'=>'cta1','l'=>'Primary button text','type'=>'text'],
                ['k'=>'cta1_url','l'=>'Primary button link','type'=>'text'],
                ['k'=>'cta2','l'=>'Secondary button text','type'=>'text'],
                ['k'=>'cta2_url','l'=>'Secondary button link','type'=>'text'],
                ['k'=>'hero_image','l'=>'Hero image','type'=>'image'],
            ]],
            ['t'=>'Intro section', 'f'=>[
                ['k'=>'intro_heading','l'=>'Heading','type'=>'text'],
                ['k'=>'intro_body','l'=>'Body','type'=>'textarea','rich'=>1],
            ]],
            ['t'=>'Checklist section', 'f'=>[
                ['k'=>'list_heading','l'=>'Heading','type'=>'text'],
                ['k'=>'list_items','l'=>'Items (one per line)','type'=>'textarea'],
            ]],
            ['t'=>'Cards section', 'f'=>[
                ['k'=>'cards_heading','l'=>'Heading','type'=>'text'],
                ['k'=>'cards_intro','l'=>'Intro','type'=>'textarea','rich'=>1],
                ['k'=>'card1_title','l'=>'Card 1 title','type'=>'text'], ['k'=>'card1_text','l'=>'Card 1 text','type'=>'textarea'],
                ['k'=>'card2_title','l'=>'Card 2 title','type'=>'text'], ['k'=>'card2_text','l'=>'Card 2 text','type'=>'textarea'],
                ['k'=>'card3_title','l'=>'Card 3 title','type'=>'text'], ['k'=>'card3_text','l'=>'Card 3 text','type'=>'textarea'],
                ['k'=>'card4_title','l'=>'Card 4 title','type'=>'text'], ['k'=>'card4_text','l'=>'Card 4 text','type'=>'textarea'],
                ['k'=>'card5_title','l'=>'Card 5 title','type'=>'text'], ['k'=>'card5_text','l'=>'Card 5 text','type'=>'textarea'],
                ['k'=>'card6_title','l'=>'Card 6 title','type'=>'text'], ['k'=>'card6_text','l'=>'Card 6 text','type'=>'textarea'],
            ]],
            ['t'=>'Secondary text', 'f'=>[
                ['k'=>'sec2_heading','l'=>'Heading','type'=>'text'],
                ['k'=>'sec2_body','l'=>'Body','type'=>'textarea','rich'=>1],
                ['k'=>'sec2_image','l'=>'Image (e.g. founder photo)','type'=>'image'],
            ]],
            ['t'=>'Final call to action', 'f'=>[
                ['k'=>'cta_h','l'=>'Heading','type'=>'text'],
                ['k'=>'cta_p','l'=>'Text','type'=>'textarea'],
                ['k'=>'cta_btn','l'=>'Button text','type'=>'text'],
                ['k'=>'cta_url','l'=>'Button link','type'=>'text'],
            ]],
        ];
    }

    // ---- generic page renderer ----
    public static function render_generic($key) {
        $c = self::page_content($key);
        $L = self::logos();
        $e = function($k) use ($c){ return isset($c[$k]) ? esc_html($c[$k]) : ''; };
        $has = function($k) use ($c){ return isset($c[$k]) && trim($c[$k]) !== ''; };
        $edit = self::session() && !empty($_GET['_ed']);
        $t = function($k) use ($c,$edit){ $v=isset($c[$k])?esc_html($c[$k]):''; return $edit?'<span class="imed" data-fk="'.esc_attr($k).'">'.$v.'</span>':$v; };
        $body = function($k,$cls) use ($c,$has,$t){ if(!$has($k)) return ''; $v=$c[$k]; if(preg_match('/<(p|br|ul|ol|li|h[1-6]|strong|em|blockquote|a|div|span)\b/i',$v)){ return '<div class="'.trim($cls.' ib-richfield').'">'.wp_kses_post($v).'</div>'; } return '<p class="'.$cls.'">'.$t($k).'</p>'; };
        $ia = function($k) use ($edit){ return $edit?(' data-fk="'.esc_attr($k).'" class="imed-img"'):''; };
        $cards = '';
        for ($i=1;$i<=6;$i++){
            if ($has('card'.$i.'_title') || $has('card'.$i.'_text')) {
                $cards .= '<div class="g-card reveal"><div class="g-card-n">'.sprintf('%02d',$i).'</div><h3>'.$t('card'.$i.'_title').'</h3><p>'.$t('card'.$i.'_text').'</p></div>';
            }
        }
        $list='';
        if ($has('list_items')) {
            foreach (preg_split('/\r\n|\r|\n/',$c['list_items']) as $ln){ $ln=trim($ln); if($ln!=='') $list.='<li><span class="tick">✓</span>'.esc_html($ln).'</li>'; }
        }
        $btn = function($label,$url,$k='') use ($edit){ $l=trim($label); if($l==='') return ''; $u=$url?esc_url($url):'#'; $cls='btn btn-primary'.($edit&&$k?' imed':''); $dk=($edit&&$k)?(' data-fk="'.esc_attr($k).'"'):''; return '<a class="'.$cls.'"'.$dk.' href="'.$u.'">'.esc_html($l).'</a>'; };
        $btn2 = function($label,$url,$k='') use ($edit){ $l=trim($label); if($l==='') return ''; $u=$url?esc_url($url):'#'; $cls='btn btn-ghost'.($edit&&$k?' imed':''); $dk=($edit&&$k)?(' data-fk="'.esc_attr($k).'"'):''; return '<a class="'.$cls.'"'.$dk.' href="'.$u.'">'.esc_html($l).'</a>'; };

        ob_start(); ?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if(!defined('WPSEO_VERSION')): ?><title><?php echo $has('meta_title')?$e('meta_title'):esc_html(get_the_title()); ?></title>
<?php if($has('meta_desc')) echo '<meta name="description" content="'.esc_attr($c['meta_desc']).'">'; endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><?php $fav=self::logos()['favicon']; if($fav) echo '<link rel="icon" href="'.esc_url($fav).'"><link rel="apple-touch-icon" href="'.esc_url($fav).'">'; ?>
<?php echo self::theme_fonts_link(); ?><?php echo self::styles(); ?><?php echo self::gen_styles(); ?><?php echo self::block_css(); ?><?php echo self::theme_css(); ?>
<?php wp_head(); ?>
</head><body id="top">
<?php echo self::site_header($L['brand_logo']); ?>
<main>
  <section class="g-hero"><span class="blob a"></span>
    <div class="wrap g-hero-grid">
      <div>
        <?php if($has('hero_eyebrow')) echo '<span class="eyebrow reveal">'.$t('hero_eyebrow').'</span>'; ?>
        <h1 class="reveal d1"><?php echo $t('hero_h1'); ?></h1>
        <?php echo $body('hero_sub','lead reveal d2'); ?>
        <div class="hero-actions reveal d3"><?php echo $btn($c['cta1']??'',$c['cta1_url']??'','cta1').$btn2($c['cta2']??'',$c['cta2_url']??'','cta2'); ?></div>
      </div>
      <?php if($has('hero_image')) echo '<div class="g-hero-media reveal d2"><div class="frame"><img src="'.esc_url($c['hero_image']).'" alt=""'.$ia('hero_image').'></div></div>'; ?>
    </div>
  </section>

  <?php echo self::render_blocks($key); ?>
  <?php if($key==='insights') echo self::posts_grid_section(); elseif($key==='p6c5052f2') echo self::blog_hub_html(); ?>

  <?php if($has('intro_heading')||$has('intro_body')): ?>
  <section class="block"><div class="wrap g-narrow reveal">
    <?php if($has('intro_heading')) echo '<h2 class="g-h2">'.$t('intro_heading').'</h2>'; ?>
    <?php echo $body('intro_body','g-body'); ?>
  </div></section>
  <?php endif; ?>

  <?php if($list): ?>
  <section class="block g-soft"><div class="wrap g-narrow reveal">
    <?php if($has('list_heading')) echo '<h2 class="g-h2">'.$t('list_heading').'</h2>'; ?>
    <ul class="g-list"><?php echo $list; ?></ul>
  </div></section>
  <?php endif; ?>

  <?php if($cards): ?>
  <section class="block"><div class="wrap">
    <div class="sec-head center reveal"><?php if($has('cards_heading')) echo '<h2>'.$t('cards_heading').'</h2>'; ?><?php echo $body('cards_intro',''); ?></div>
    <div class="g-cards"><?php echo $cards; ?></div>
  </div></section>
  <?php endif; ?>

  <?php if($has('sec2_heading')||$has('sec2_body')): ?>
  <section class="block g-soft"><div class="wrap <?php echo $has('sec2_image')?'g-split':'g-narrow'; ?> reveal">
    <?php if($has('sec2_image')) echo '<div class="g-split-media"><img src="'.esc_url($c['sec2_image']).'" alt="'.esc_attr($c['sec2_heading']).'"'.$ia('sec2_image').'></div>'; ?>
    <div>
    <?php if($has('sec2_heading')) echo '<h2 class="g-h2">'.$t('sec2_heading').'</h2>'; ?>
    <?php echo $body('sec2_body','g-body'); ?>
    </div>
  </div></section>
  <?php endif; ?>

  <?php if($has('cta_h')): ?>
  <section class="block cta"><div class="wrap reveal">
    <h2><?php echo $t('cta_h'); ?></h2><?php echo $body('cta_p',''); ?>
    <a class="btn btn-gold<?php echo $edit?' imed':''; ?>"<?php echo $edit?' data-fk="cta_btn"':''; ?> style="font-size:16px;padding:16px 36px" href="<?php echo $has('cta_url')?esc_url($c['cta_url']):'#'; ?>"><?php echo $has('cta_btn')?$e('cta_btn'):'Book a Discovery Call'; ?></a>
  </div></section>
  <?php endif; ?>
</main>
<?php echo self::site_footer(self::logos()['brand_logo_white']); ?>
<script>var io=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}})},{threshold:.12});document.querySelectorAll('.reveal').forEach(function(el){io.observe(el)});
var h=document.getElementById('hdr');if(h)window.addEventListener('scroll',function(){h.classList.toggle('scrolled',window.scrollY>16)});var _mb=document.getElementById('mbtn'),_mm=document.getElementById('mmenu');if(_mb&&_mm)_mb.addEventListener('click',function(){_mm.style.display=_mm.style.display==='flex'?'none':'flex';});</script>
<?php if($edit): ?>
<style>.imed{outline:1px dashed transparent;outline-offset:2px;cursor:text;transition:.12s;border-radius:3px;pointer-events:auto}.imed:hover{outline-color:#eab526;background:rgba(234,181,38,.16)}.imed-active{outline:2px solid #eab526 !important;background:rgba(234,181,38,.2)}.imed-img{cursor:pointer;outline:3px dashed transparent;outline-offset:3px;pointer-events:auto}.imed-img:hover{outline-color:#eab526}body.imed-on a{pointer-events:none}body.imed-on a.imed{pointer-events:auto}</style>
<script>(function(){document.body.classList.add('imed-on');function send(fk){parent.postMessage({imed:'edit',fk:fk},'*');}document.addEventListener('click',function(e){var el=e.target.closest('.imed,.imed-img');if(!el)return;e.preventDefault();e.stopPropagation();document.querySelectorAll('.imed-active').forEach(function(x){x.classList.remove('imed-active');});el.classList.add('imed-active');send(el.getAttribute('data-fk'));},true);window.addEventListener('message',function(ev){var d=ev.data||{};if(d.imed==='update'){var t=document.querySelector('[data-fk="'+d.fk+'"]');if(t){if(t.tagName==='IMG'){t.src=d.val;}else{t.textContent=d.val;}}}if(d.imed==='blur'){document.querySelectorAll('.imed-active').forEach(function(x){x.classList.remove('imed-active');});}});})();</script>
<?php endif; ?>
<?php echo self::block_js(); ?>
<?php wp_footer(); ?>
</body></html><?php
        return ob_get_clean();
    }

    public static function blog_hub_html(){
        $q=new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>40,'ignore_sticky_posts'=>true,'no_found_rows'=>true));
        if(!$q->have_posts()){ wp_reset_postdata(); return '<section class="block"><div class="wrap g-narrow" style="text-align:center"><p style="color:var(--muted)">New articles are coming soon.</p></div></section>'; }
        $posts=array();
        while($q->have_posts()){ $q->the_post(); $id=get_the_ID(); $cats=get_the_category(); $posts[]=array('title'=>get_the_title(),'url'=>get_permalink(),'img'=>get_the_post_thumbnail_url($id,'large'),'cat'=>($cats?$cats[0]->name:'Insights'),'catslug'=>($cats?$cats[0]->slug:'insights'),'excerpt'=>wp_trim_words(get_the_excerpt(),24),'feat'=>(get_post_meta($id,'_impacter_featured',true)==='1')); }
        wp_reset_postdata();
        $feat=null; foreach($posts as $i=>$p){ if($p['feat']){ $feat=$p; unset($posts[$i]); break; } }
        if(!$feat){ $feat=array_shift($posts); }
        $posts=array_values($posts);
        $catmap=array(); if($feat)$catmap[$feat['catslug']]=$feat['cat']; foreach($posts as $p){ $catmap[$p['catslug']]=$p['cat']; }
        $ico=self::icon_svg('arrow');
        $out='<style>.bloghub .blog-feat{display:grid;grid-template-columns:1.15fr 1fr;border-radius:18px;overflow:hidden;box-shadow:var(--shadow);margin:0 0 34px;background:#fff;text-decoration:none;color:inherit}.bloghub .blog-feat-img{min-height:310px;background-size:cover;background-position:center}.bloghub .blog-feat-body{padding:36px 40px;display:flex;flex-direction:column;justify-content:center}.bloghub .blog-feat-body h2{font-size:27px;line-height:1.25;margin:12px 0 12px;color:var(--navy)}.bloghub .blog-feat-body p{color:var(--muted);margin-bottom:20px}.bloghub .blog-tools{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:26px}.bloghub .blog-cats{display:flex;gap:8px;flex-wrap:wrap}.bloghub .blog-cat{border:1.5px solid var(--line);background:#fff;color:var(--navy);padding:8px 17px;border-radius:999px;font-weight:600;font-size:14px;cursor:pointer;font-family:inherit}.bloghub .blog-cat.on{background:var(--navy);color:#fff;border-color:var(--navy)}.bloghub .blog-search{border:1.5px solid var(--line);border-radius:999px;padding:10px 18px;font:inherit;font-size:14px;min-width:230px}.bloghub .blog-item{text-decoration:none;color:inherit}@media(max-width:820px){.bloghub .blog-feat{grid-template-columns:1fr}.bloghub .blog-feat-img{min-height:200px}}</style>';
        $out.='<section class="block bloghub"><div class="wrap">';
        if($feat){ $out.='<a class="blog-feat" href="'.esc_url($feat['url']).'">'; if($feat['img'])$out.='<div class="blog-feat-img" style="background-image:url(\''.esc_url($feat['img']).'\')"></div>'; $out.='<div class="blog-feat-body"><span class="g-card-n">'.esc_html($feat['cat']).' &middot; Featured</span><h2>'.esc_html($feat['title']).'</h2><p>'.esc_html($feat['excerpt']).'</p><span class="btn btn-gold has-ico">'.$ico.'<span>Read article</span></span></div></a>'; }
        $out.='<div class="blog-tools"><div class="blog-cats"><button type="button" class="blog-cat on" data-cat="all">All</button>';
        foreach($catmap as $sl=>$nm){ $out.='<button type="button" class="blog-cat" data-cat="'.esc_attr($sl).'">'.esc_html($nm).'</button>'; }
        $out.='</div><input type="search" class="blog-search" placeholder="Search articles..." aria-label="Search articles"></div>';
        $out.='<div class="g-cards blog-grid">';
        foreach($posts as $p){ $out.='<a class="g-card blog-item" href="'.esc_url($p['url']).'" data-cat="'.esc_attr($p['catslug']).'" data-title="'.esc_attr(strtolower($p['title'])).'">'; if($p['img'])$out.='<img src="'.esc_url($p['img']).'" alt="" style="width:100%;height:172px;object-fit:cover;border-radius:12px;margin-bottom:12px">'; $out.='<div class="g-card-n">'.esc_html($p['cat']).'</div><h3>'.esc_html($p['title']).'</h3><p style="color:var(--muted);font-size:14px;margin-top:6px">'.esc_html($p['excerpt']).'</p></a>'; }
        $out.='</div><p class="blog-empty" style="display:none;text-align:center;color:var(--muted);margin-top:22px">No articles match your search.</p></div>';
        $out.='<script>(function(){var h=document.querySelector(".bloghub");if(!h)return;var items=h.querySelectorAll(".blog-item"),cats=h.querySelectorAll(".blog-cat"),search=h.querySelector(".blog-search"),empty=h.querySelector(".blog-empty"),cur="all";function ap(){var q=(search.value||"").toLowerCase().trim(),shown=0;Array.prototype.forEach.call(items,function(it){var okc=cur==="all"||it.getAttribute("data-cat")===cur,okq=!q||(it.getAttribute("data-title")||"").indexOf(q)>-1,v=okc&&okq;it.style.display=v?"":"none";if(v)shown++;});if(empty)empty.style.display=shown?"none":"block";}Array.prototype.forEach.call(cats,function(b){b.onclick=function(){Array.prototype.forEach.call(cats,function(x){x.classList.remove("on");});b.classList.add("on");cur=b.getAttribute("data-cat");ap();};});if(search)search.oninput=ap;})();</script>';
        $out.='</section>';
        return $out;
    }
    public static function posts_grid_section(){
        $q=new WP_Query(['post_type'=>'post','post_status'=>'publish','posts_per_page'=>9,'ignore_sticky_posts'=>true]);
        if(!$q->have_posts()){ wp_reset_postdata(); return '<section class="block"><div class="wrap g-narrow" style="text-align:center"><p style="color:var(--muted)">New articles are coming soon.</p></div></section>'; }
        $out='<section class="block"><div class="wrap"><div class="g-cards">';
        while($q->have_posts()){ $q->the_post(); $img=get_the_post_thumbnail_url(get_the_ID(),'medium'); $cats=get_the_category(); $cn=$cats?esc_html($cats[0]->name):'Insights';
            $out.='<a class="g-card reveal" href="'.esc_url(get_permalink()).'" style="display:block">'.($img?'<img src="'.esc_url($img).'" alt="" style="width:100%;height:170px;object-fit:cover;border-radius:12px;margin-bottom:14px">':'').'<div class="g-card-n">'.$cn.'</div><h3>'.esc_html(get_the_title()).'</h3></a>';
        }
        wp_reset_postdata(); return $out.'</div></div></section>';
    }
    public static function related_posts_html($exclude){
        $q=new WP_Query(['post_type'=>'post','post_status'=>'publish','posts_per_page'=>3,'post__not_in'=>[(int)$exclude],'ignore_sticky_posts'=>true,'no_found_rows'=>true]);
        if(!$q->have_posts()){ wp_reset_postdata(); return ''; }
        $out='<section class="post-related"><h2>More insights</h2><div class="g-cards">';
        while($q->have_posts()){ $q->the_post(); $img=get_the_post_thumbnail_url(get_the_ID(),'medium'); $cats=get_the_category(); $cn=$cats?esc_html($cats[0]->name):'Insights'; $out.='<a class="g-card reveal" href="'.esc_url(get_permalink()).'" style="display:block">'.($img?'<img src="'.esc_url($img).'" alt="" style="width:100%;height:160px;object-fit:cover;border-radius:12px;margin-bottom:12px">':'').'<div class="g-card-n">'.$cn.'</div><h3>'.esc_html(get_the_title()).'</h3></a>'; }
        wp_reset_postdata(); return $out.'</div></section>';
    }
    public static function render_post($id){
        $p=get_post($id); if(!$p) return '';
        $key='post_'.$id; $c=self::page_content($key); $L=self::logos();
        $title=get_the_title($id); $cats=get_the_category($id); $catname=$cats?esc_html($cats[0]->name):'Insights';
        $img=get_the_post_thumbnail_url($id,'large');
        $mt=!empty($c['meta_title'])?$c['meta_title']:$title.' — Impacter Solutions';
        $md=!empty($c['meta_desc'])?$c['meta_desc']:wp_trim_words(wp_strip_all_tags($p->post_content),28);
        $date=get_the_date('',$id);
        ob_start(); ?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if(!defined('WPSEO_VERSION')): ?><title><?php echo esc_html($mt); ?></title>
<meta name="description" content="<?php echo esc_attr($md); ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><?php $fav=$L['favicon']; if($fav) echo '<link rel="icon" href="'.esc_url($fav).'"><link rel="apple-touch-icon" href="'.esc_url($fav).'">'; ?>
<?php echo self::theme_fonts_link(); ?><?php echo self::styles(); ?><?php echo self::gen_styles(); ?><?php echo self::block_css(); ?><?php echo self::theme_css(); ?>
<style>.post-hero{padding:66px 0 26px;background:linear-gradient(180deg,var(--cream),#fff);text-align:center}.post-hero h1{font-size:clamp(28px,4vw,48px);max-width:15em;margin:12px auto 12px;color:var(--navy)}.post-meta{color:var(--muted);font-size:14px}.post-feat{max-width:940px;margin:22px auto 0;border-radius:18px;box-shadow:var(--shadow);width:100%;display:block}.ib-article{max-width:900px;margin:0 auto;padding:26px 22px 6px}.ib-article .wrap{max-width:none;padding-left:0;padding-right:0}.ib-article .ib-text,.ib-article .ib-rich{font-size:17.5px;line-height:1.8}.ib-article .ib-text p,.ib-article .ib-rich p{margin:0 0 1.15em}.ib-article .ib-rich h2,.ib-article .ib-rich h3{margin-top:1.5em;color:var(--navy)}.ib-article .ib-rich a,.ib-article .ib-text a{color:var(--red);text-decoration:underline}.ib-article blockquote{border-left:4px solid var(--gold);padding:4px 0 4px 20px;margin:1.3em 0;font-style:italic;font-size:20px;color:var(--navy)}.post-related{max-width:1140px;margin:24px auto 0;padding:0 22px}.post-related h2{text-align:center;margin-bottom:22px}</style>
<?php wp_head(); ?>
</head><body id="top">
<?php echo self::site_header($L['brand_logo']); ?>
<main>
<section class="post-hero"><div class="wrap"><span class="eyebrow"><?php echo $catname; ?></span><h1><?php echo esc_html($title); ?></h1><p class="post-meta"><?php echo esc_html($date); ?> &middot; By Dr. Maryam Habib</p></div></section>
<?php if($img): ?><div class="wrap"><img class="post-feat" src="<?php echo esc_url($img); ?>" alt=""></div><?php endif; ?>
<div class="ib-article"><?php echo self::render_blocks($key); ?></div>
<?php echo self::related_posts_html($id); ?>
<section class="block cta" id="cta"><div class="wrap reveal"><h2>Build a food business that sells and nourishes</h2><p>Work with Impacter Solutions to turn nutrition into growth.</p><?php echo self::cta_html('style="font-size:16px;padding:16px 36px"'); ?></div></section>
</main>
<?php echo self::site_footer($L['brand_logo_white']); ?>
<script>var io=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}})},{threshold:.12});document.querySelectorAll('.reveal').forEach(function(el){io.observe(el)});var h=document.getElementById('hdr');if(h)window.addEventListener('scroll',function(){h.classList.toggle('scrolled',window.scrollY>16)});var _mb=document.getElementById('mbtn'),_mm=document.getElementById('mmenu');if(_mb&&_mm)_mb.addEventListener('click',function(){_mm.style.display=_mm.style.display==='flex'?'none':'flex';});</script>
<?php echo self::block_js(); ?>
<?php wp_footer(); ?>
</body></html><?php
        return ob_get_clean();
    }

    public static function site_header($logo) {
        $nav = self::nav_html();
        return '<header id="hdr"><div class="wrap nav"><a class="logo" href="'.esc_url(home_url('/')).'"><img src="'.esc_url($logo).'" alt="Impacter Solutions"></a>'
            . '<nav class="nav-links">'.$nav.'</nav>'
            . '<div class="nav-cta">'.self::cta_html().'<button class="menu-btn" id="mbtn" aria-label="Menu">&#9776;</button></div></div>'
            . '<div class="mobile-menu" id="mmenu">'.$nav.self::cta_html('style="margin-top:12px;justify-content:center"').'</div></header>';
    }
    public static function site_footer($logow) {
        return '<footer><div class="wrap"><div class="foot-grid">'
            . '<div><div class="logo" style="background:#fff;padding:9px 13px;border-radius:12px;display:inline-block"><img src="'.esc_url($logow).'" alt="Impacter Solutions" style="height:40px;display:block"></div>'
            . '<p style="max-width:27em;color:#8b96b5">Nutrition-informed agrifood business growth — helping African food SMEs and support institutions turn nutrition into product value, trust, investment readiness, and profitable growth.</p>'
            . '<p style="margin-top:12px"><a href="https://www.linkedin.com/in/dr-maryam-habib-ba039622/" target="_blank" rel="noopener" style="color:#c9a227;font-weight:600;text-decoration:none">LinkedIn &#8599;</a></p></div>'
            . '<div><h4>Explore</h4><ul><li><a href="'.esc_url(home_url('/v2/about/')).'">About</a></li><li><a href="'.esc_url(home_url('/v2/directors/')).'">Board &amp; Directors</a></li><li><a href="'.esc_url(home_url('/v2/team/')).'">Our Team</a></li><li><a href="'.esc_url(home_url('/v2/services/')).'">Services</a></li><li><a href="'.esc_url(home_url('/v2/work-with-us/')).'">Work With Us</a></li><li><a href="'.esc_url(home_url('/v2/resources/')).'">Resources</a></li><li><a href="'.esc_url(home_url('/v2/blog/')).'">Blog</a></li></ul></div>'
            . '<div><h4>More</h4><ul><li><a href="'.esc_url(home_url('/v2/events-programs/')).'">Events &amp; Programs</a></li><li><a href="'.esc_url(home_url('/v2/msmes-mini-dictionary/')).'">MSMEs Mini-Dictionary</a></li><li><a href="'.esc_url(home_url('/v2/contact/')).'">Contact</a></li></ul></div>'
            . '<div><h4>Contact</h4><ul><li><a href="mailto:info@impactersolutions.com">info@impactersolutions.com</a></li><li><a href="tel:+2348161329114">+234 816 132 9114</a></li><li style="color:#8b96b5">3B Biskra Street, Abacha Estate, Wuse Zone 4, Abuja</li></ul></div>'
            . '</div><div class="foot-bottom"><span>© '.date('Y').' Impacter Solutions. All rights reserved.</span><span><a href="'.esc_url(home_url('/v2/privacy-policy/')).'" style="color:inherit;text-decoration:underline">Privacy Policy</a></span></div></div></footer>';
    }

    public static function gen_styles() {
        return '<style>
        .g-hero{position:relative;padding:88px 0 64px;background:radial-gradient(1000px 520px at 84% -10%,#eef2fb 0,rgba(238,242,251,0) 60%),linear-gradient(180deg,var(--cream),#fff);overflow:hidden}
        .g-hero-grid{position:relative;z-index:1;display:grid;grid-template-columns:1.1fr .9fr;gap:52px;align-items:center}
        .g-hero h1{font-size:clamp(32px,4.2vw,54px);margin:16px 0 20px}.g-hero .lead{font-size:18px;color:var(--muted);max-width:34em;margin-bottom:28px}
        .g-hero-media .frame{border-radius:22px;overflow:hidden;box-shadow:var(--shadow-lg);border:6px solid #fff}.g-hero-media img{width:100%;aspect-ratio:840/560;object-fit:cover}
        .g-narrow{max-width:820px}.g-h2{font-size:clamp(26px,3vw,38px);margin-bottom:16px;color:var(--navy)}.g-body{font-size:17.5px;color:var(--muted);white-space:pre-line}
        .g-soft{background:var(--cream)}
        .g-list{list-style:none;display:grid;gap:14px;margin-top:8px}.g-list li{display:flex;gap:12px;font-size:16px;color:var(--ink);align-items:flex-start}
        .g-list .tick{flex:none;width:24px;height:24px;border-radius:50%;background:rgba(47,125,79,.15);color:var(--green);display:grid;place-items:center;font-weight:800;font-size:12px;margin-top:2px}
        .g-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
        .g-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:28px;transition:.25s}.g-card:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
        .g-card-n{font-family:Poppins,sans-serif;font-weight:700;color:var(--gold);font-size:15px;margin-bottom:8px}.g-card h3{font-size:19px;margin-bottom:10px}.g-card p{color:var(--muted);font-size:14.5px}
        .cta h2{color:#fff}.cta .wrap{position:relative;z-index:1}
        @media(max-width:940px){.g-hero-grid{grid-template-columns:1fr;gap:34px}.g-cards{grid-template-columns:1fr}}
        .g-split{display:grid;grid-template-columns:.85fr 1.15fr;gap:44px;align-items:center;max-width:1020px;margin:0 auto}.g-split-media img{border-radius:20px;box-shadow:var(--shadow-lg);width:100%;object-fit:cover;aspect-ratio:4/5;border:6px solid #fff}@media(max-width:800px){.g-split{grid-template-columns:1fr;gap:26px}}
        @media(max-width:700px){.g-cards{grid-template-columns:1fr}}
        </style>';
    }

    public static function page_permalink($key){
        $reg=get_option('impacter_cms_registry',[]);
        if(is_array($reg) && !empty($reg[$key])){ $u=get_permalink($reg[$key]); if($u) return $u; }
        return home_url('/v2/'.$key.'/');
    }

    public static function gen_defaults($key) {
        $base = [
            'meta_title'=>'','meta_desc'=>'','hero_eyebrow'=>'','hero_h1'=>'','hero_sub'=>'',
            'cta1'=>'Book a Discovery Call','cta1_url'=>home_url('/v2/contact/'),'cta2'=>'','cta2_url'=>'','hero_image'=>'',
            'intro_heading'=>'','intro_body'=>'','list_heading'=>'','list_items'=>'',
            'cards_heading'=>'','cards_intro'=>'','card1_title'=>'','card1_text'=>'','card2_title'=>'','card2_text'=>'',
            'card3_title'=>'','card3_text'=>'','card4_title'=>'','card4_text'=>'','card5_title'=>'','card5_text'=>'','card6_title'=>'','card6_text'=>'',
            'sec2_heading'=>'','sec2_body'=>'','sec2_image'=>'','cta_h'=>'','cta_p'=>'','cta_btn'=>'Book a Discovery Call','cta_url'=>home_url('/v2/contact/'),
        ];
        $d = [];
        switch ($key) {
        case 'about':
            $d = [
                'meta_title'=>'About Impacter Solutions | Nutrition, Food Systems, and Agrifood SME Growth.',
                'meta_desc'=>'Learn how Impacter Solutions connects nutrition, food systems, and business profitability to support stronger African agrifood SMEs.',
                'hero_eyebrow'=>'About Impacter Solutions',
                'hero_h1'=>'Food businesses are central to Africa’s nutrition and food security future.',
                'hero_sub'=>'Impacter Solutions exists to close the gap between business growth and nutrition outcomes — helping African agrifood SMEs become commercially strong, nutritionally relevant, and ready for growth.',
                'cta1'=>'Work With Us','cta1_url'=>home_url('/v2/work-with-us/'),'cta2'=>'Read Insights','cta2_url'=>home_url('/v2/insights/'),
                'intro_heading'=>'Why Impacter exists',
                'intro_body'=>'Too many African agrifood businesses grow without a nutrition strategy, credible claims, clear positioning, buyer readiness, or a strong profitability logic. We exist to close the gap between business growth and nutrition outcomes — making nutrition part of how products are designed, trusted, priced, marketed, financed, and positioned for growth.',
                'sec2_heading'=>'Founder story — Dr Maryam Habib',
                'sec2_body'=>'Impacter Solutions is led by Dr Maryam Habib, whose work sits at the intersection of medicine, nutrition, public health, food systems, policy, and business strategy. With over two decades across public institutions, donor and international NGOs, and the private sector — within Nigeria and across the African continent — she helps clients connect enterprise development with healthier food systems.',
                'cards_heading'=>'What we stand for',
                'card1_title'=>'Nutrition as business value','card1_text'=>'Nutrition is a growth lever — not charity, decoration, or public-health language alone.',
                'card2_title'=>'Profitable, nutritious foods','card2_text'=>'Businesses should be able to nourish people and make money doing it.',
                'card3_title'=>'Credible food claims','card3_text'=>'Nutrition and quality claims that are defensible, trusted, and market-ready.',
                'card4_title'=>'Market systems that shape diets','card4_text'=>'Channels and buyers that recognise and reward nutrition value.',
                'card5_title'=>'SDG2 relevance','card5_text'=>'Business growth tied to food security and the reduction of malnutrition.',
                'cta_h'=>'Partner with Impacter to build stronger food businesses for healthier food systems.',
                'cta_btn'=>'Work With Us','cta_url'=>home_url('/v2/work-with-us/'),
            ];
            break;
        case 'services':
            $d = [
                'meta_title'=>'Services | Nutrition-Focused Agrifood Business Advisory in Africa.',
                'meta_desc'=>'Explore nutrition-focused advisory services for product innovation, market access, investment readiness, food safety, training, and policy.',
                'hero_eyebrow'=>'Our Services',
                'hero_h1'=>'Where nutrition, profit, and market relevance work together.',
                'hero_sub'=>'Advisory services for food businesses and ecosystem actors who want nutrition to strengthen product value, trust, pricing, markets, investment, and food systems contribution.',
                'cta2'=>'Choose a Service','cta2_url'=>'#services',
                'intro_heading'=>'What nutrition-informed agrifood business growth means',
                'intro_body'=>'We help food businesses make nutrition part of how their products are designed, trusted, priced, marketed, financed, and positioned for growth — connecting three outcomes on every engagement: profitability, nutrition, and food systems value.',
                'cards_heading'=>'Six nutrition-focused service areas',
                'card1_title'=>'Nutrition-Led Product Innovation','card1_text'=>'Reformulation, fortification, biofortified ingredients, nutrient retention, product improvement, and labelling alignment.',
                'card2_title'=>'Nutrition-Sensitive Market Access','card2_text'=>'Institutional, donor-linked, retail, and structured market pathways where nutrition value is recognised.',
                'card3_title'=>'Nutrition Investment Readiness','card3_text'=>'Nutrition impact metrics, investor language, donor readiness, pitch narrative, and partnership case.',
                'card4_title'=>'Food Safety & Regulatory Positioning','card4_text'=>'Food safety, labelling, claims, quality, compliance, and regulatory defensibility.',
                'card5_title'=>'Nutrition Capacity Building','card5_text'=>'Training for owners, managers, teams, BDSPs, and support programmes.',
                'card6_title'=>'Policy & Ecosystem Positioning','card6_text'=>'Advisory for policy, donors, investors, programmes, procurement, and enabling systems.',
                'sec2_heading'=>'How we work',
                'sec2_body'=>'Discover → Diagnose → Prioritise → Advise → Support → Review. A clear, practical pathway from where your business is today to stronger nutrition value and profitable growth.',
                'cta_h'=>'Unsure where to start? Book a discovery call.',
            ];
            break;
        case 'svc-product':
            $d = [
                'meta_title'=>'Nutrition-Led Product Innovation | Impacter Solutions.',
                'meta_desc'=>'Improve food products through nutrition-led formulation, fortification, ingredient sourcing, processing, labelling, and growth strategy.',
                'hero_eyebrow'=>'Service · Nutrition-Led Product Innovation','hero_h1'=>'Nutrition-Led Product Innovation','cta1'=>'Request a Product Review',
                'hero_sub'=>'Stronger nutrition value, better ingredient logic, clearer claims, and product improvement before growth.',
                'intro_heading'=>'Core focus','intro_body'=>'Reformulation, fortification, biofortified ingredient sourcing, nutrient retention through processing, product improvement, and labelling alignment.',
                'sec2_heading'=>'Best for','sec2_body'=>'SMEs with food products that need stronger nutrition value, better ingredient logic, clearer claims, or product improvement before scaling.',
                'list_heading'=>'What you get','list_items'=>"Product nutrition review\nIngredient and formulation feedback\nNutrient retention notes\nFortification or reformulation options\nLabelling review\nProduct improvement roadmap",
                'cta_h'=>'Ready to strengthen your product?','cta_btn'=>'Request a Product Review',
            ];
            break;
        case 'svc-market':
            $d = [
                'meta_title'=>'Nutrition-Sensitive Market Access | Impacter Solutions.',
                'meta_desc'=>'Help nutrition-forward agrifood SMEs prepare for institutional, donor-linked, retail, and structured market opportunities.',
                'hero_eyebrow'=>'Service · Nutrition-Sensitive Market Access','hero_h1'=>'Nutrition-Sensitive Market Access','cta1'=>'Assess Market Readiness',
                'hero_sub'=>'Market access is not just selling more — it is entering channels where nutrition value is recognised and trusted.',
                'intro_heading'=>'Core focus','intro_body'=>'School feeding, safety-net programmes, humanitarian procurement, institutional buyers, retail, distributors, exporters, and nutrition-sensitive procurement opportunities.',
                'sec2_heading'=>'Best for','sec2_body'=>'SMEs with nutrition-forward products that want better markets, stronger buyers, or institutional procurement opportunities.',
                'list_heading'=>'What you get','list_items'=>"Market access assessment\nBuyer profile\nChannel-fit guidance\nProcurement readiness checklist\nProduct information pack\nBuyer pitch direction",
                'cta_h'=>'Ready for better buyers?','cta_btn'=>'Assess Market Readiness',
            ];
            break;
        case 'svc-invest':
            $d = [
                'meta_title'=>'Nutrition Investment Readiness | Impacter Solutions.',
                'meta_desc'=>'Translate nutrition value into credible metrics, pitch narratives, and investor or donor-ready business cases for agrifood SMEs.',
                'hero_eyebrow'=>'Service · Nutrition Investment Readiness','hero_h1'=>'Nutrition Investment Readiness','cta1'=>'Review Investment Readiness',
                'hero_sub'=>'Bridge business value and development value — with credible nutrition metrics and an investor-ready narrative.',
                'intro_heading'=>'Core focus','intro_body'=>'Nutrition impact metrics, funder language, investor narrative, donor reporting logic, partnership case, and food systems impact framing.',
                'sec2_heading'=>'Best for','sec2_body'=>'Growth-stage SMEs, nutrition-focused food brands, accelerators, investors, donors, and businesses applying for grants or investment.',
                'list_heading'=>'What you get','list_items'=>"Investment readiness review\nPitch story\nNutrition impact logic\nBasic impact metric table\nPartnership brief\nReadiness roadmap",
                'cta_h'=>'Ready to raise with credibility?','cta_btn'=>'Review Investment Readiness',
            ];
            break;
        case 'svc-safety':
            $d = [
                'meta_title'=>'Food Safety and Regulatory Positioning | Impacter Solutions.',
                'meta_desc'=>'Strengthen food safety, labelling, claims, quality systems, and regulatory positioning for nutrition-focused food businesses.',
                'hero_eyebrow'=>'Service · Food Safety & Regulatory Positioning','hero_h1'=>'Food Safety and Regulatory Positioning','cta1'=>'Review Food Safety and Claims',
                'hero_sub'=>'Risk protection plus market advantage — defensible claims and buyer trust signals.',
                'intro_heading'=>'Core focus','intro_body'=>'Food safety, labelling, nutrition claims, compliance readiness, quality assurance, recall risk, and buyer trust signals.',
                'sec2_heading'=>'Best for','sec2_body'=>'Food processors and packaged food brands making nutrition, health, natural, fortified, or quality-related claims.',
                'list_heading'=>'What you get','list_items'=>"Food safety and claims review\nLabel improvement notes\nRegulatory risk notes\nQuality and trust checklist\nPractical compliance roadmap",
                'cta_h'=>'Protect your product and your claims.','cta_btn'=>'Review Food Safety and Claims',
            ];
            break;
        case 'svc-capacity':
            $d = [
                'meta_title'=>'Nutrition Capacity Building for Agrifood SME Owners and Teams.',
                'meta_desc'=>'Train founders and teams to integrate nutrition into sourcing, product design, quality systems, market strategy, and growth decisions.',
                'hero_eyebrow'=>'Service · Nutrition Capacity Building','hero_h1'=>'Nutrition Capacity Building','cta1'=>'Request Training Support',
                'hero_sub'=>'Training that connects nutrition decisions to business decisions — not generic workshops.',
                'intro_heading'=>'Core focus','intro_body'=>'Training, workshops, coaching, BDSP curriculum, founder learning, team capacity, and nutrition-informed business habits.',
                'sec2_heading'=>'Best for','sec2_body'=>'Agrifood SME owners, managers, production teams, BDSPs, accelerators, associations, and donor-supported SME programmes.',
                'list_heading'=>'What you get','list_items'=>"Training modules\nFacilitation\nWorksheets and diagnostics\nFounder action plans\nTeam learning guides\nPost-training advisory options",
                'cta_h'=>'Build a team that thinks nutrition and business together.','cta_btn'=>'Request Training Support',
            ];
            break;
        case 'svc-policy':
            $d = [
                'meta_title'=>'Policy and Ecosystem Positioning | Nutrition-Forward Agrifood SME Systems.',
                'meta_desc'=>'Advisory support for donors, investors, government, and ecosystem actors building nutrition-forward agrifood SME systems.',
                'hero_eyebrow'=>'Service · Policy & Ecosystem Positioning','hero_h1'=>'Policy and Ecosystem Positioning','cta1'=>'Discuss an Ecosystem Partnership',
                'hero_sub'=>'The high-authority lane — institutional in weight, practical in delivery.',
                'intro_heading'=>'Core focus','intro_body'=>'Policy, procurement, SME support models, investor criteria, donor programme design, ecosystem strategy, and nutrition-forward SME recognition.',
                'sec2_heading'=>'Best for','sec2_body'=>'Donors, NGOs, government actors, investors, accelerators, procurement programmes, and food systems platforms.',
                'list_heading'=>'What you get','list_items'=>"Policy briefs\nProgramme design input\nEcosystem analysis\nProcurement recommendations\nNutrition-informed SME support frameworks\nAdvisory support",
                'cta_h'=>'Build nutrition-forward systems for agrifood SMEs.','cta_btn'=>'Discuss an Ecosystem Partnership',
            ];
            break;
        case 'work':
            $d = [
                'meta_title'=>'Work With Impacter Solutions | Nutrition-Focused Agrifood Business Support.',
                'meta_desc'=>'Work with Impacter Solutions to build profitable agrifood businesses and programmes that advance nutrition and food systems outcomes.',
                'hero_eyebrow'=>'Work With Us','hero_h1'=>'Find where you fit — and the right next step.',
                'hero_sub'=>'We work with SMEs, donors, investors, and ecosystem actors to build profitable businesses and programmes that advance nutrition and food systems outcomes.',
                'cta1'=>'Submit an Enquiry','cta1_url'=>home_url('/v2/contact/'),'cta2'=>'Book a Discovery Call','cta2_url'=>home_url('/v2/contact/'),
                'cards_heading'=>'Client pathways',
                'card1_title'=>'Agrifood SMEs','card1_text'=>'Product review, positioning, market access, pricing, investment readiness, and growth advisory.',
                'card2_title'=>'Donors & implementing partners','card2_text'=>'Programme design, SME diagnostics, training, ecosystem strategy, and nutrition integration.',
                'card3_title'=>'Investors & accelerators','card3_text'=>'Nutrition impact screening, investment readiness support, and portfolio strengthening.',
                'card4_title'=>'Government & ecosystem actors','card4_text'=>'Policy, procurement, and enabling-environment support for nutrition-forward SMEs.',
                'cta_h'=>'Tell us where your business or programme is today.','cta_btn'=>'Submit an Enquiry','cta_url'=>home_url('/v2/contact/'),
            ];
            break;
        case 'insights':
            $d = [
                'meta_title'=>'Insights | Nutrition-Informed Agrifood Business Growth in Africa.',
                'meta_desc'=>'Read insights on nutrition-informed agrifood business growth, food safety, market access, investment readiness, policy, and SDG2.',
                'hero_eyebrow'=>'Insights','hero_h1'=>'Insights on nutrition-informed agrifood business growth.',
                'hero_sub'=>'Practical thinking on product value, food safety, market access, investment readiness, policy, and SDG2 — for African agrifood SMEs and the actors who support them.',
                'cta1'=>'Join Impacter Digest','cta1_url'=>'#digest','cta2'=>'Book a Discovery Call','cta2_url'=>home_url('/v2/contact/'),
                'cards_heading'=>'Browse by topic',
                'card1_title'=>'Product Innovation','card1_text'=>'Reformulation, fortification, ingredients, nutrient retention, labelling.',
                'card2_title'=>'Market Access','card2_text'=>'Institutional, donor-linked, retail, humanitarian, and export pathways.',
                'card3_title'=>'Investment Readiness','card3_text'=>'Impact metrics, funder language, pitch narratives, partnership readiness.',
                'card4_title'=>'Food Safety, Labelling & Claims','card4_text'=>'Quality systems, nutrition claims, regulatory positioning, buyer trust.',
                'card5_title'=>'Capacity Building','card5_text'=>'Founder training, team capacity, BDSP learning, business habits.',
                'card6_title'=>'Food Systems, Policy & SDG2','card6_text'=>'Ecosystems, procurement, investment systems, food security, malnutrition.',
                'sec2_heading'=>'Impacter Digest','sec2_body'=>'Our thinking on agrifood SMEs, food systems, and nutrition — straight into your inbox. (Article feed and newsletter sign-up will connect to WordPress Posts on go-live.)',
                'cta_h'=>'Work with Impacter to put these ideas to work.',
            ];
            break;
        case 'contact':
            $d = [
                'meta_title'=>'Contact Impacter Solutions | Nutrition-Focused Agrifood Advisory.',
                'meta_desc'=>'Contact Impacter Solutions for advisory, training, diagnostics, partnerships, and nutrition-focused agrifood business support.',
                'hero_eyebrow'=>'Contact','hero_h1'=>'Let’s talk about your food business or programme.',
                'hero_sub'=>'Tell us who you are and what support you need. We help agrifood SMEs, donors, investors, and ecosystem actors move nutrition and profit forward together.',
                'cta1'=>'Submit Enquiry','cta1_url'=>'#enquiry',
                'intro_heading'=>'How to reach us','intro_body'=>'Use the enquiry form (connecting on go-live) to tell us your name, organisation, country, who you are (SME founder, donor, investor, government, NGO, or other), and the support you need. We will point you to the right next step.',
                'list_heading'=>'What to include','list_items'=>"Your name and organisation\nEmail and phone number\nCountry\nWho you are contacting us as\nWhat support you need\nWebsite or social link, and preferred contact method",
                'cta_h'=>'Prefer to talk first?','cta_btn'=>'Book a Discovery Call','cta_url'=>home_url('/v2/contact/'),
            ];
            break;
        }
        return array_merge($base, $d);
    }

    /* ============ HYBRID BLOCK BUILDER ============ */
    public static function blocks_of($key){
        $json = get_option('impacter_cms_blocks_'.$key, '');
        $b = $json ? json_decode($json, true) : [];
        return is_array($b) ? $b : [];
    }

    public static function render_blocks($key){
        $blocks = self::blocks_of($key);
        if (!$blocks) return '';
        $h = '<section class="ib-wrap"><div class="wrap ib-col">';
        foreach ($blocks as $b){ if (is_array($b) && !empty($b['type'])) $h .= self::render_block_w($b); }
        $h .= '</div></section>';
        return $h;
    }

    public static function rte_inline($t){
        $t=esc_html($t);
        $t=preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/',function($m){ $u=esc_url($m[2]); return $u?'<a href="'.$u.'" target="_blank" rel="noopener">'.$m[1].'</a>':$m[1]; },$t);
        $t=preg_replace('/\*\*([^*]+)\*\*/','<strong>$1</strong>',$t);
        $t=preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/','<em>$1</em>',$t);
        return $t;
    }
    public static function rte_render($raw){
        $lines=preg_split('/\r\n|\r|\n/',(string)$raw); $out=''; $inlist=false;
        foreach($lines as $ln){
            if(preg_match('/^\s*[-*]\s+(.*)$/',$ln,$mm)){ if(!$inlist){$out.='<ul>';$inlist=true;} $out.='<li>'.self::rte_inline($mm[1]).'</li>'; }
            else { if($inlist){$out.='</ul>';$inlist=false;} if(trim($ln)==='') $out.='<br>'; else $out.=self::rte_inline($ln).'<br>'; }
        }
        if($inlist)$out.='</ul>';
        return preg_replace('/(<br>)+$/','',$out);
    }

    public static function available_forms(){
        $out=[];
        $cf=get_posts(['post_type'=>'wpcf7_contact_form','numberposts'=>50,'post_status'=>'publish','suppress_filters'=>false]);
        foreach($cf as $f){ $out[]=['sc'=>'[contact-form-7 id="'.$f->ID.'" title="'.esc_attr($f->post_title).'"]','label'=>$f->post_title.' (contact form)']; }
        if(shortcode_exists('newsletter')) $out[]=['sc'=>'[newsletter]','label'=>'Newsletter signup'];
        if(shortcode_exists('newsletter_form')) $out[]=['sc'=>'[newsletter_form]','label'=>'Newsletter form'];
        return $out;
    }
    public static function block_wrap($b,$html){
        if(!is_array($b)||$html==='') return $html;
        $m=['s'=>14,'m'=>34,'l'=>64]; $sty='';
        if(isset($m[$b['mtop']??''])) $sty.='margin-top:'.$m[$b['mtop']].'px;';
        if(isset($m[$b['mbot']??''])) $sty.='margin-bottom:'.$m[$b['mbot']].'px;';
        $fsm=['s'=>'15px','l'=>'21px','xl'=>'27px']; $fwm=['n'=>'400','m'=>'600','b'=>'800']; $extra='';
        if(isset($fsm[$b['fsize']??''])){ $sty.='--ibfs:'.$fsm[$b['fsize']].';'; $extra.=' ib-typo-s'; }
        if(isset($fwm[$b['weight']??''])){ $sty.='--ibfw:'.$fwm[$b['weight']].';'; $extra.=' ib-typo-w'; }
        $anim=in_array(($b['anim']??''),['up','in','zoom'],true)?$b['anim']:'';
        $hide=!empty($b['hidem']);
        if($sty===''&&$anim===''&&!$hide&&$extra==='') return $html;
        $cls='ib-b'.$extra; if($anim)$cls.=' ib-anim anim-'.$anim; if($hide)$cls.=' ib-hide-mob';
        return '<div class="'.$cls.'"'.($sty?' style="'.$sty.'"':'').'>'.$html.'</div>';
    }
    public static function render_block_w($b){
        if(!is_array($b)||empty($b['type'])) return '';
        return self::block_wrap($b, self::render_block($b));
    }

    public static function render_block($b){
        $t = $b['type'];
        $align = $b['align'] ?? 'left'; if(!in_array($align,['left','center','right'],true)) $align='left';
        $off = max(-45,min(45,(int)($b['offset']??0))); $ost = $off?(' style="position:relative;left:'.$off.'%"'):'';
        switch ($t){
            case 'heading':
                $tag = (($b['size'] ?? 'h2') === 'h3') ? 'h3' : 'h2';
                return '<'.$tag.' class="ib-h al-'.$align.'"'.$ost.'>'.esc_html($b['text'] ?? '').'</'.$tag.'>';
            case 'text':
                $rh=trim($b['html']??'');
                if($rh!==''&&trim(wp_strip_all_tags($rh))!==''){ return '<div class="ib-rich"'.$ost.'>'.wp_kses_post($rh).'</div>'; }
                $raw=$b['text']??''; if(trim($raw)==='') return '';
                return '<div class="ib-text al-'.$align.'"'.$ost.'>'.self::rte_render($raw).'</div>';
            case 'richtext':
                $html=trim($b['html']??''); if($html===''||trim(wp_strip_all_tags($html))==='') return '';
                return '<div class="ib-rich"'.$ost.'>'.wp_kses_post($html).'</div>';
            case 'image':
                $u = esc_url($b['url'] ?? ''); if (!$u) return '';
                $w = $b['width'] ?? 'full'; if(!in_array($w,['s','m','full'],true)) $w='full';
                $r = !empty($b['rounded']) ? ' rounded' : '';
                $wpx = (int)($b['wpx'] ?? 0);
                if ($wpx > 0) {
                    return '<div class="ib-imgwrap al-'.$align.'"'.$ost.'><img class="ib-img'.$r.'" style="max-width:'.$wpx.'px;width:100%;height:auto" src="'.$u.'" alt=""></div>';
                }
                return '<div class="ib-imgwrap al-'.$align.'"'.$ost.'><img class="ib-img w-'.$w.$r.'" src="'.$u.'" alt=""></div>';
            case 'button':
                $st = $b['style'] ?? 'primary'; if(!in_array($st,['primary','gold','ghost'],true)) $st='primary';
                $ico=self::icon_svg($b['icon'] ?? '');
                return '<div class="ib-btnwrap al-'.$align.'"'.$ost.'><a class="btn btn-'.$st.($ico?' has-ico':'').'" href="'.esc_url($b['url'] ?? '#').'">'.$ico.'<span>'.esc_html($b['label'] ?? 'Button').'</span></a></div>';
            case 'video':
                $u = $b['url'] ?? '';
                if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})~', $u, $m))
                    return '<div class="ib-video"><iframe src="https://www.youtube.com/embed/'.esc_attr($m[1]).'" frameborder="0" allowfullscreen loading="lazy"></iframe></div>';
                if ($u) return '<div class="ib-video"><video src="'.esc_url($u).'" controls></video></div>';
                return '';
            case 'cards':
                $cols = (($b['cols'] ?? 3) == 2) ? 2 : 3;
                $items = $b['items'] ?? []; if (!is_array($items)) $items = [];
                $c = '<div class="ib-cards c-'.$cols.'">';
                foreach ($items as $it){ if(!is_array($it)) continue; $c .= '<div class="ib-card"><h4>'.esc_html($it['title'] ?? '').'</h4><p>'.esc_html($it['text'] ?? '').'</p></div>'; }
                return $c.'</div>';
            case 'stats':
                $items=$b['items']??[]; if(!is_array($items)) $items=[];
                $c='<div class="ib-stats">';
                foreach($items as $it){ if(!is_array($it))continue; $c.='<div class="ib-stat"><b>'.esc_html($it['num']??'').'</b><span>'.esc_html($it['label']??'').'</span></div>'; }
                return $c.'</div>';
            case 'divider': return '<hr class="ib-div">';
            case 'spacer':
                $sz = $b['size'] ?? 'm'; if(!in_array($sz,['s','m','l'],true)) $sz='m';
                return '<div class="ib-spacer sp-'.$sz.'"></div>';
            case 'columns':
                $cn=(int)($b['cols']??2); if($cn<2)$cn=2; if($cn>4)$cn=4;
                $kids=$b['children']??[]; if(!is_array($kids)) $kids=[];
                $inner=''; foreach($kids as $ch){ if(is_array($ch)&&!empty($ch['type'])) $inner.='<div class="ib-colcell">'.self::render_block_w($ch).'</div>'; }
                if($inner==='') return '';
                return '<div class="ib-columns cols-'.$cn.'"'.$ost.'>'.$inner.'</div>';
            case 'accordion':
                $items=$b['items']??[]; if(!is_array($items)) $items=[];
                $c='<div class="ib-acc-wrap"'.$ost.'>';
                foreach($items as $it){ if(!is_array($it))continue; $q=esc_html($it['q']??''); if($q==='')continue; $c.='<details class="ib-acc"><summary>'.$q.'</summary><div class="ib-acc-body">'.nl2br(esc_html($it['a']??'')).'</div></details>'; }
                return $c.'</div>';
            case 'tabs':
                $items=$b['items']??[]; if(!is_array($items)) $items=[];
                $nav=''; $pan=''; $i0=0;
                foreach($items as $it){ if(!is_array($it))continue; $ti=esc_html($it['title']??'Tab'); $nav.='<button type="button" class="ib-tab'.($i0===0?' on':'').'" data-i="'.$i0.'">'.$ti.'</button>'; $pan.='<div class="ib-tabpane'.($i0===0?' on':'').'" data-i="'.$i0.'">'.nl2br(esc_html($it['text']??'')).'</div>'; $i0++; }
                if(!$i0) return '';
                return '<div class="ib-tabs"'.$ost.'><div class="ib-tabnav">'.$nav.'</div><div class="ib-tabpanes">'.$pan.'</div></div>';
            case 'testimonial':
                $q=esc_html($b['quote']??''); if($q==='')return '';
                $av=esc_url($b['avatar']??''); $nm=esc_html($b['name']??''); $rl=esc_html($b['role']??'');
                $avh=$av?'<img class="ib-tst-av" src="'.$av.'" alt="">':'';
                return '<figure class="ib-tst'.($align==='center'?' al-center':'').'"'.$ost.'><blockquote class="ib-tst-q">&ldquo;'.$q.'&rdquo;</blockquote><figcaption class="ib-tst-cap">'.$avh.'<span><b>'.$nm.'</b>'.($rl?'<i>'.$rl.'</i>':'').'</span></figcaption></figure>';
            case 'gallery':
                $imgs=$b['images']??[]; if(!is_array($imgs)) $imgs=[];
                $cn=(int)($b['cols']??3); if($cn<2)$cn=2; if($cn>4)$cn=4;
                $c='<div class="ib-gal cols-'.$cn.'"'.$ost.'>'; $any=false;
                foreach($imgs as $u){ $u=esc_url($u); if(!$u)continue; $any=true; $c.='<a class="ib-gal-i" href="'.$u.'" data-lb><img src="'.$u.'" alt="" loading="lazy"></a>'; }
                if(!$any) return '';
                return $c.'</div>';
            case 'iconlist':
                $items=$b['items']??[]; if(!is_array($items)) $items=[];
                $c='<ul class="ib-iconlist"'.$ost.'>'; $any=false;
                foreach($items as $it){ if(!is_array($it))continue; $ic=esc_html($it['icon']??'•'); $tx=esc_html($it['text']??''); if($tx==='')continue; $any=true; $c.='<li><span class="ib-ico">'.($ic!==''?$ic:'•').'</span><span>'.$tx.'</span></li>'; }
                if(!$any) return '';
                return $c.'</ul>';
            case 'pricing':
                $plans=$b['plans']??[]; if(!is_array($plans)) $plans=[];
                $plans=array_values(array_filter($plans,function($p){return is_array($p)&&(($p['name']??'')!==''||($p['price']??'')!=='');}));
                if(!$plans) return '';
                $cn=min(count($plans),3);
                $c='<div class="ib-pricing cols-'.$cn.'"'.$ost.'>';
                foreach($plans as $p){
                    $feat=''; foreach(($p['features']??[]) as $f){ $f=esc_html($f); if($f!=='') $feat.='<li>'.$f.'</li>'; }
                    $btn=''; if(!empty($p['cta'])) $btn='<a class="btn btn-primary" href="'.esc_url($p['url']??'#').'">'.esc_html($p['cta']).'</a>';
                    $c.='<div class="ib-plan'.(!empty($p['featured'])?' featured':'').'"><h4>'.esc_html($p['name']??'').'</h4><div class="ib-price">'.esc_html($p['price']??'').'</div>'.(($p['desc']??'')!==''?'<p class="ib-plan-desc">'.esc_html($p['desc']).'</p>':'').'<ul>'.$feat.'</ul>'.$btn.'</div>';
                }
                return $c.'</div>';
            case 'form':
                $sc=trim($b['shortcode']??''); if($sc==='') return '';
                if(!preg_match('/^\[(contact-form-7|newsletter|newsletter_form)\b/',$sc)) return '';
                return '<div class="ib-form"'.$ost.'>'.do_shortcode($sc).'</div>';
            case 'section':
                $bg = preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['bg']??''))?$b['bg']:'';
                $col = preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['color']??''))?$b['color']:'';
                $bgimg = esc_url($b['bgimg']??''); $bgvid = esc_url($b['bgvid']??''); $ov = max(0,min(100,(int)($b['overlay']??0)));
                $bg2 = preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['bg2']??''))?$b['bg2']:''; $grad = !empty($b['grad'])&&$bg&&$bg2;
                $padmap=['s'=>'34px','m'=>'60px','l'=>'92px']; $padv=$padmap[$b['pad']??'m']??'60px';
                $sty='padding:'.$padv.' 26px;border-radius:16px;margin:22px 0;position:relative;overflow:hidden;';
                if($col)$sty.='color:'.$col.';';
                if($bgimg){ $sty.='background-image:url(\''.$bgimg.'\');background-size:cover;background-position:center;'; if($bg)$sty.='background-color:'.$bg.';'; }
                elseif($grad){ $sty.='background:linear-gradient(135deg,'.$bg.','.$bg2.');'; }
                elseif($bg){ $sty.='background:'.$bg.';'; }
                $bgmedia='';
                if($bgvid){ $bgmedia.='<video class="ib-secvid" src="'.$bgvid.'" autoplay muted loop playsinline></video>'; }
                if($ov>0 && ($bgimg||$bgvid)){ $oc=$bg?:'#000000'; $bgmedia.='<div class="ib-secov" style="background:'.$oc.';opacity:'.($ov/100).'"></div>'; }
                $layout=$b['layout']??'stack'; if(!in_array($layout,['stack','split-left','split-right'],true)) $layout='stack';
                $kids=$b['children']??[]; if(!is_array($kids)) $kids=[];
                if(($layout=='split-left'||$layout=='split-right') && count($kids)>=2){
                    $media='<div class="ib-split-media">'.self::render_block_w($kids[0]).'</div>';
                    $rest=''; for($z=1;$z<count($kids);$z++){ if(is_array($kids[$z])&&!empty($kids[$z]['type'])) $rest.=self::render_block_w($kids[$z]); }
                    $bodyd='<div class="ib-split-body">'.$rest.'</div>';
                    $cols=($layout=='split-right')?($bodyd.$media):($media.$bodyd);
                    return '<div class="ib-section ib-split" style="'.$sty.'">'.$bgmedia.'<div class="ib-seccontent">'.$cols.'</div></div>';
                }
                $inner='';
                foreach($kids as $ch){ if(is_array($ch)&&!empty($ch['type'])) $inner.=self::render_block_w($ch); }
                return '<div class="ib-section" style="'.$sty.'">'.$bgmedia.'<div class="ib-seccontent">'.$inner.'</div></div>';
        }
        return '';
    }

    public static function block_css(){
        return '<style>
        .ib-wrap{padding:16px 0 44px}.ib-col{max-width:860px}
.ib-section{overflow:hidden}.ib-section>*:first-child{margin-top:0}.ib-section .ib-h,.ib-section .ib-text{color:inherit}.ib-split .ib-seccontent{display:grid;grid-template-columns:1fr 1fr;gap:36px;align-items:center}.ib-secvid{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0}.ib-secov{position:absolute;inset:0;z-index:1}.ib-seccontent{position:relative;z-index:2}.ib-split-media img,.ib-split-media .ib-img{margin:0;width:100%}.ib-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:22px;text-align:center;margin:18px 0}.ib-stat b{display:block;font-family:Poppins,system-ui,sans-serif;font-size:clamp(30px,4vw,44px);color:var(--navy);line-height:1}.ib-stat span{font-size:13px;color:var(--muted);margin-top:6px;display:block}.ib-section .ib-stat b,.ib-section .ib-stat span{color:inherit}@media(max-width:700px){.ib-split .ib-seccontent{grid-template-columns:1fr;gap:20px}}
        .ib-h{font-size:clamp(24px,3vw,34px);color:var(--navy);margin:18px 0 10px;font-family:Poppins,system-ui,sans-serif}.ib-h.al-center{text-align:center}.ib-h.al-right{text-align:right}
        .ib-text{font-size:17px;color:var(--muted);margin:10px 0;line-height:1.7}.ib-text.al-center{text-align:center}.ib-text.al-right{text-align:right}.ib-text a{color:var(--red);text-decoration:underline}.ib-text strong{color:var(--navy);font-weight:700}.ib-text ul{margin:10px 0 10px 4px;padding-left:20px;list-style:disc}.ib-text li{margin:5px 0}.ib-section .ib-text a{color:inherit;text-decoration:underline}.ib-section .ib-text strong{color:inherit}
        .ib-imgwrap{margin:16px 0}.ib-imgwrap.al-center{text-align:center}.ib-imgwrap.al-right{text-align:right}
        .ib-img{display:inline-block;border-radius:8px;box-shadow:var(--shadow-sm)}.ib-img.rounded{border-radius:20px}.ib-img.w-s{max-width:300px;width:100%}.ib-img.w-m{max-width:540px;width:100%}.ib-img.w-full{width:100%}
        .ib-btnwrap{margin:16px 0}.ib-btnwrap.al-center{text-align:center}.ib-btnwrap.al-right{text-align:right}.btn.has-ico{display:inline-flex;align-items:center;gap:9px}.ib-ico{width:18px;height:18px;flex:none;display:inline-block;vertical-align:middle}
        .ib-video{margin:18px 0;border-radius:16px;overflow:hidden;box-shadow:var(--shadow)}.ib-video iframe,.ib-video video{width:100%;aspect-ratio:16/9;display:block;border:0}
        .ib-cards{display:grid;gap:18px;margin:18px 0}.ib-cards.c-2{grid-template-columns:repeat(2,1fr)}.ib-cards.c-3{grid-template-columns:repeat(3,1fr)}
        .ib-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px}.ib-card h4{font-size:18px;color:var(--navy);margin-bottom:8px;font-family:Poppins,sans-serif}.ib-card p{font-size:14.5px;color:var(--muted)}
        .ib-div{border:0;border-top:1px solid var(--line);margin:26px 0}
        .ib-spacer.sp-s{height:22px}.ib-spacer.sp-m{height:46px}.ib-spacer.sp-l{height:84px}
        @media(max-width:800px){.ib-cards.c-2,.ib-cards.c-3{grid-template-columns:1fr}}
.ib-columns{display:grid;gap:22px;margin:18px 0}.ib-columns.cols-2{grid-template-columns:repeat(2,1fr)}.ib-columns.cols-3{grid-template-columns:repeat(3,1fr)}.ib-columns.cols-4{grid-template-columns:repeat(4,1fr)}.ib-colcell>*{margin-top:0}
.ib-acc-wrap{margin:18px 0;display:flex;flex-direction:column;gap:10px}.ib-acc{border:1px solid var(--line);border-radius:12px;background:#fff;overflow:hidden}.ib-acc summary{padding:16px 20px;font-weight:700;color:var(--navy);cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;font-family:Poppins,sans-serif;gap:12px}.ib-acc summary::-webkit-details-marker{display:none}.ib-acc summary:after{content:"+";font-size:22px;color:var(--red);font-weight:400;line-height:1}.ib-acc[open] summary:after{content:"\2013"}.ib-acc-body{padding:0 20px 16px;color:var(--muted);font-size:15.5px;line-height:1.7}
.ib-tabs{margin:18px 0}.ib-tabnav{display:flex;flex-wrap:wrap;gap:6px;border-bottom:2px solid var(--line);margin-bottom:16px}.ib-tab{background:none;border:0;padding:11px 18px;font:inherit;font-weight:700;font-size:14.5px;color:var(--muted);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px}.ib-tab.on{color:var(--navy);border-bottom-color:var(--red)}.ib-tabpane{display:none;color:var(--muted);font-size:16px;line-height:1.7}.ib-tabpane.on{display:block}
.ib-tst{margin:22px 0;padding:28px 30px;background:#faf8f3;border-radius:18px;border:1px solid var(--line)}.ib-tst.al-center{text-align:center}.ib-tst-q{font-family:Poppins,system-ui,sans-serif;font-size:clamp(19px,2.4vw,25px);color:var(--navy);line-height:1.5;margin:0 0 16px}.ib-tst-cap{display:flex;align-items:center;gap:12px}.ib-tst.al-center .ib-tst-cap{justify-content:center}.ib-tst-av{width:52px;height:52px;border-radius:50%;object-fit:cover}.ib-tst-cap b{display:block;color:var(--navy)}.ib-tst-cap i{font-style:normal;font-size:13.5px;color:var(--muted)}
.ib-gal{display:grid;gap:10px;margin:18px 0}.ib-gal.cols-2{grid-template-columns:repeat(2,1fr)}.ib-gal.cols-3{grid-template-columns:repeat(3,1fr)}.ib-gal.cols-4{grid-template-columns:repeat(4,1fr)}.ib-gal-i{display:block;overflow:hidden;border-radius:10px}.ib-gal-i img{width:100%;height:100%;aspect-ratio:1;object-fit:cover;display:block;transition:.3s}.ib-gal-i:hover img{transform:scale(1.06)}
.ib-lb{position:fixed;inset:0;background:rgba(9,16,38,.9);z-index:9999;display:none;align-items:center;justify-content:center;padding:30px;cursor:zoom-out}.ib-lb img{max-width:92%;max-height:92%;border-radius:8px}
.ib-iconlist{list-style:none;margin:18px 0;padding:0;display:grid;gap:14px}.ib-iconlist li{display:flex;gap:14px;align-items:flex-start}.ib-ico{font-size:24px;line-height:1.2;flex:none}.ib-iconlist li span:last-child{font-size:16px;color:var(--muted);line-height:1.6;padding-top:2px}
.ib-pricing{display:grid;gap:22px;margin:22px 0}.ib-pricing.cols-1{grid-template-columns:minmax(0,360px);justify-content:center}.ib-pricing.cols-2{grid-template-columns:repeat(2,1fr)}.ib-pricing.cols-3{grid-template-columns:repeat(3,1fr)}.ib-plan{background:#fff;border:1px solid var(--line);border-radius:18px;padding:28px;text-align:center;display:flex;flex-direction:column}.ib-plan.featured{border:2px solid var(--navy);box-shadow:var(--shadow)}.ib-plan h4{font-size:19px;color:var(--navy);font-family:Poppins,sans-serif;margin-bottom:8px}.ib-price{font-size:34px;font-weight:800;color:var(--navy);font-family:Poppins,sans-serif;margin:6px 0}.ib-plan-desc{font-size:14px;color:var(--muted);margin-bottom:14px}.ib-plan ul{list-style:none;padding:0;margin:0 0 20px;text-align:left;display:flex;flex-direction:column;gap:9px}.ib-plan ul li{font-size:14.5px;color:var(--muted);padding-left:24px;position:relative}.ib-plan ul li:before{content:"\2713";position:absolute;left:0;color:var(--red);font-weight:700}.ib-plan .btn{margin-top:auto}
@media(max-width:800px){.ib-columns.cols-3,.ib-columns.cols-4,.ib-pricing.cols-2,.ib-pricing.cols-3,.ib-gal.cols-4{grid-template-columns:repeat(2,1fr)}.ib-tst-q{font-size:19px}}
@media(max-width:560px){.ib-columns.cols-2,.ib-columns.cols-3,.ib-columns.cols-4,.ib-pricing.cols-2,.ib-pricing.cols-3{grid-template-columns:1fr}}
.ib-anim{opacity:0;transition:opacity .7s ease,transform .7s ease;will-change:opacity,transform}.ib-anim.anim-up{transform:translateY(30px)}.ib-anim.anim-zoom{transform:scale(.93)}.ib-anim.in{opacity:1;transform:none}@media(max-width:700px){.ib-hide-mob{display:none!important}}.ib-typo-s>*{font-size:var(--ibfs)!important}.ib-typo-w>*{font-weight:var(--ibfw)!important}.ib-rich{font-size:17px;color:var(--muted);line-height:1.75;margin:12px 0}.ib-rich h2{font-size:clamp(22px,3vw,30px);color:var(--navy);margin:20px 0 10px;font-family:Poppins,sans-serif}.ib-rich h3{font-size:20px;color:var(--navy);margin:16px 0 8px;font-family:Poppins,sans-serif}.ib-rich a{color:var(--red);text-decoration:underline}.ib-rich strong,.ib-rich b{color:var(--navy)}.ib-rich ul{margin:10px 0 10px 22px;list-style:disc}.ib-rich ol{margin:10px 0 10px 22px;list-style:decimal}.ib-rich li{margin:5px 0}.ib-rich blockquote{border-left:4px solid var(--gold);padding-left:18px;margin:16px 0;font-style:italic;color:var(--navy)}.ib-rich p{margin:9px 0}.ib-section .ib-rich,.ib-section .ib-rich h2,.ib-section .ib-rich h3,.ib-section .ib-rich strong{color:inherit}.ib-rich img{max-width:100%;height:auto;border-radius:8px;margin:8px 0}.ib-rich .ql-align-center{text-align:center}.ib-rich .ql-align-right{text-align:right}.ib-rich .ql-align-justify{text-align:justify}.ib-rich .ql-size-small{font-size:.8em}.ib-rich .ql-size-large{font-size:1.4em}.ib-rich .ql-size-huge{font-size:2em}.ib-rich .ql-font-serif{font-family:Georgia,serif}.ib-rich .ql-font-monospace{font-family:monospace}.ib-rich .ql-indent-1{padding-left:3em}.ib-rich .ql-indent-2{padding-left:6em}.ib-rich .ql-indent-3{padding-left:9em}.ib-rich .ql-indent-4{padding-left:12em}.ib-rich pre{background:#0f235d;color:#e7ecfb;padding:14px 16px;border-radius:10px;overflow:auto;font-size:14px}.ib-richfield>*:first-child{margin-top:0}.ib-richfield>*:last-child{margin-bottom:0}.ib-richfield p{margin:8px 0}.ib-richfield a{color:var(--red);text-decoration:underline}.ib-richfield ul{list-style:disc;margin:8px 0 8px 22px}.ib-richfield ol{list-style:decimal;margin:8px 0 8px 22px}.ib-richfield strong,.ib-richfield b{font-weight:700}.ib-richfield .ql-align-center{text-align:center}.ib-richfield .ql-align-right{text-align:right}.ib-richfield .ql-align-justify{text-align:justify}.ib-richfield .ql-size-large{font-size:1.25em}.ib-richfield .ql-size-huge{font-size:1.6em}.ib-richfield .ql-size-small{font-size:.85em}.ib-form{margin:18px 0}.ib-form input[type=text],.ib-form input[type=email],.ib-form input[type=tel],.ib-form textarea,.ib-form select{width:100%;padding:12px 14px;border:1.5px solid var(--line);border-radius:9px;font:inherit;font-size:15px;margin:5px 0;background:#fff}.ib-form textarea{min-height:120px}.ib-form label{display:block;font-weight:600;margin:12px 0 2px;font-size:14px}.ib-form input[type=submit],.ib-form button[type=submit],.ib-form .wpcf7-submit{background:var(--gold) url(data:image/svg+xml,%3Csvg%20xmlns=%22http://www.w3.org/2000/svg%22%20viewBox=%220%200%2024%2024%22%20fill=%22none%22%20stroke=%22%230f235d%22%20stroke-width=%222%22%20stroke-linecap=%22round%22%20stroke-linejoin=%22round%22%3E%3Cpath%20d=%22M22%202%2011%2013%22/%3E%3Cpath%20d=%22M22%202%2015%2022%2011%2013%202%209z%22/%3E%3C/svg%3E) no-repeat 20px center;background-size:17px 17px;color:#0f235d;border:0;padding:14px 34px 14px 48px;border-radius:12px;font:inherit;font-size:15px;font-weight:800;cursor:pointer;margin-top:12px;display:inline-block;width:auto;box-shadow:0 10px 24px -12px rgba(234,181,38,.6)}.ib-form input[type=submit]:hover,.ib-form button[type=submit]:hover,.ib-form .wpcf7-submit:hover{filter:brightness(1.05);transform:translateY(-1px)}.ib-form .wpcf7-spinner{display:none!important}.ib-form .wpcf7-not-valid-tip{color:#c0392b;font-size:13px;margin-top:4px;display:block}.ib-form .wpcf7-response-output{border:1.5px solid var(--line);border-radius:9px;padding:11px 15px;margin:14px 0 0;font-size:14px;color:#16203a}.ib-form .wpcf7-form.invalid .wpcf7-response-output,.ib-form .wpcf7-form.failed .wpcf7-response-output{border-color:#e2a0a0;background:#fbeaea;color:#933}.ib-form .wpcf7-form.sent .wpcf7-response-output{border-color:#a8d5b5;background:#eaf6ee;color:#1c6b39}
        </style>';
    }

    public static function block_js(){
        return '<script>(function(){
        document.querySelectorAll(".ib-tabs").forEach(function(tb){var nav=tb.querySelectorAll(".ib-tab"),pan=tb.querySelectorAll(".ib-tabpane");nav.forEach(function(btn){btn.addEventListener("click",function(){var i=btn.getAttribute("data-i");nav.forEach(function(x){x.classList.remove("on");});pan.forEach(function(x){x.classList.toggle("on",x.getAttribute("data-i")===i);});btn.classList.add("on");});});});
        var lbs=document.querySelectorAll("[data-lb]");if(lbs.length){var ov=document.createElement("div");ov.className="ib-lb";ov.innerHTML="<img alt=\'\'>";document.body.appendChild(ov);var im=ov.querySelector("img");ov.addEventListener("click",function(){ov.style.display="none";});lbs.forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();im.src=a.getAttribute("href");ov.style.display="flex";});});}
        var ao=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add("in");ao.unobserve(x.target);}});},{threshold:.12});document.querySelectorAll(".ib-anim").forEach(function(el){ao.observe(el);});
        })();</script>';
    }

    public static function block_editor_css(){
        return '.ib-list{display:flex;flex-direction:column;gap:10px;margin:10px 0}
        .ib-block{border:1px solid var(--line);border-radius:10px;background:#fff;overflow:hidden}
        .ib-bhead{display:flex;align-items:center;gap:8px;padding:8px 12px;background:var(--bg);border-bottom:1px solid var(--line);font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
        .ib-bhead b{color:var(--navy)}.ib-grip{cursor:grab;color:#b3bace;font-weight:700}
        .ib-del{margin-left:auto;border:0;background:transparent;color:var(--red);font-weight:700;cursor:pointer;font-size:15px}
        .ib-bbody{padding:12px}
        .ib-block input,.ib-block textarea,.ib-block select{width:100%;padding:9px 11px;border:1.5px solid var(--line);border-radius:8px;font:inherit;font-size:13px;background:#fff;color:var(--ink)}
        .ib-block textarea{min-height:60px}
        .ib-set{display:flex;gap:12px;flex-wrap:wrap;margin-top:8px}.ib-set label{margin-top:0}.ib-set>*{flex:0 0 auto}.ib-set select{width:auto}
        .ib-prev{max-height:100px;width:auto;border-radius:8px;margin-bottom:8px;border:1px solid var(--line);display:block}
        .ib-add{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
        .ib-add .ib-addbtn{background:#fff;border:1.5px solid var(--line);color:var(--navy);padding:9px 15px;border-radius:999px;font:inherit;font-weight:600;font-size:13px;cursor:pointer}
        .ib-add .ib-addbtn:hover{border-color:var(--navy);background:var(--bg)}.ib-slist{margin:8px 0;padding-left:10px;border-left:2px dashed var(--line);min-height:6px}.ib-slabel{font-size:11px;font-weight:700;color:var(--muted);margin:12px 0 4px;text-transform:uppercase;letter-spacing:.06em}.ib-sadd{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}.ib-saddbtn{background:var(--bg);border:1px solid var(--line);color:var(--navy);padding:6px 11px;border-radius:999px;font:inherit;font-weight:600;font-size:12px;cursor:pointer}.ib-off{width:82px;vertical-align:middle;margin-left:4px}.ib-adv{margin-top:11px;border-top:1px dashed var(--line);padding-top:9px}.ib-adv>summary{cursor:pointer;font-size:11.5px;font-weight:700;color:var(--muted);list-style:none}.ib-adv>summary::-webkit-details-marker{display:none}.ib-adv>summary:before{content:"\25B8 ";color:var(--navy)}.ib-adv[open]>summary:before{content:"\25BE "}.ib-rte-tb{display:flex;gap:5px;margin-bottom:6px;flex-wrap:wrap}.ib-rte-tb button{border:1px solid var(--line);background:#fff;border-radius:6px;padding:5px 11px;font-size:12px;cursor:pointer;color:var(--navy);line-height:1}.ib-rte-tb button:hover{background:var(--bg);border-color:var(--navy)}.ib-rte2-tb{display:flex;gap:4px;margin-bottom:6px;flex-wrap:wrap}.ib-rte2-tb button{border:1px solid var(--line);background:#fff;border-radius:6px;padding:5px 9px;font-size:12px;cursor:pointer;color:var(--navy)}.ib-rte2-tb button:hover{background:var(--bg);border-color:var(--navy)}.ib-rte-edit{min-height:120px;border:1.5px solid var(--line);border-radius:8px;padding:12px 14px;font-size:14.5px;line-height:1.65;background:#fff;color:var(--ink)}.ib-rte-edit:focus{outline:2px solid var(--navy);border-color:var(--navy)}.ib-rte-edit:empty:before{content:attr(data-ph);color:#9aa3bd}.ib-rte-edit h2{font-size:21px;margin:10px 0;color:var(--navy)}.ib-rte-edit h3{font-size:18px;margin:8px 0;color:var(--navy)}.ib-rte-edit ul{margin-left:20px;list-style:disc}.ib-rte-edit ol{margin-left:20px;list-style:decimal}.ib-rte-edit blockquote{border-left:3px solid var(--gold);padding-left:12px;margin:8px 0;color:var(--muted)}.ib-rte-edit a{color:var(--red);text-decoration:underline}.ib-quill-host{background:#fff;border-radius:8px}.ib-quill-host .ql-toolbar.ql-snow{border:1.5px solid var(--line);border-top-left-radius:8px;border-top-right-radius:8px;flex-wrap:wrap}.ib-quill-host .ql-container.ql-snow{border:1.5px solid var(--line);border-top:0;border-bottom-left-radius:8px;border-bottom-right-radius:8px;font-family:inherit;font-size:14.5px}.ib-quill-host .ql-editor{min-height:170px;line-height:1.6}.ib-quill-host .ql-editor.ql-blank:before{color:#9aa3bd;font-style:normal}@media(max-width:600px){.ib-quill-host .ql-toolbar.ql-snow{padding:5px}.ib-quill-host .ql-formats{margin-right:6px}}.ib-etools{display:flex;gap:8px;margin:2px 0 12px;flex-wrap:wrap}.ib-etool{border:1px solid var(--line);background:#fff;border-radius:8px;padding:8px 13px;font:inherit;font-weight:600;font-size:12.5px;color:var(--navy);cursor:pointer}.ib-etool:hover:not(:disabled){background:var(--bg);border-color:var(--navy)}.ib-etool:disabled{opacity:.4;cursor:not-allowed}.ib-bhead .ib-dup{margin-left:auto}.ib-dup,.ib-copy{border:0;background:transparent;cursor:pointer;font-size:14px;color:var(--muted);padding:0 4px}.ib-dup:hover,.ib-copy:hover{color:var(--navy)}.ib-bhead .ib-del{margin-left:2px}.ib-save{border:0;background:transparent;cursor:pointer;font-size:14px;color:var(--gold);padding:0 4px}.ib-save:hover{color:#c99400}.ib-bhead .ib-save{margin-left:auto}.ib-bhead .ib-dup{margin-left:2px}.ib-empty{font-size:12px;color:var(--muted)}.ib-sx{opacity:.55;margin-left:6px;font-size:11px}.ib-sx:hover{opacity:1;color:var(--red)}.ib-up,.ib-down{border:0;background:transparent;cursor:pointer;font-size:10px;color:#b3bace;padding:0 2px}.ib-up:hover,.ib-down:hover{color:var(--navy)}.ib-auto{background:#fff7e6;border:1px solid #f0d98a;border-radius:9px;padding:11px 13px;margin-bottom:10px;font-size:13px;color:#7a5b00;line-height:1.7}.ib-tplgrp{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:14px 0 5px}.ib-tplbig{text-align:left;flex-direction:column;align-items:flex-start;min-width:150px}.ib-tplbig .ib-tpldesc{display:block;font-weight:500;font-size:10.5px;color:var(--muted);margin-top:3px;text-transform:none;letter-spacing:0}.ib-tplbig:hover .ib-tpldesc{color:#e7e7ea}.ib-block[data-type=section]{border:2px solid var(--navy)}.ib-tpl{display:flex;flex-wrap:wrap;gap:7px;margin:4px 0 6px}.ib-tplbtn{background:#fff;border:1.5px solid var(--navy);color:var(--navy);padding:8px 13px;border-radius:9px;font:inherit;font-weight:700;font-size:12px;cursor:pointer;transition:.15s}.ib-tplbtn:hover{background:var(--navy);color:#fff}.ib-guide-step{display:flex;align-items:center;gap:9px;font-weight:800;font-size:13.5px;color:var(--navy);margin:20px 0 9px}.ib-guide-step small{font-weight:500;color:var(--muted);font-size:11.5px}.ib-stepn{width:23px;height:23px;border-radius:50%;background:var(--navy);color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center;flex:none}.pbhint{background:#eef2fb;border:1px solid #d7e0f4;border-radius:10px;padding:11px 13px;line-height:1.6;color:var(--navy)}.ib-slash{position:relative;margin-top:14px}.ib-slash input{width:100%;padding:11px 14px;border:1.5px solid var(--navy);border-radius:10px;font:inherit;font-size:14px;background:#fff;color:var(--ink)}.ib-menu{position:absolute;left:0;right:0;top:100%;margin-top:5px;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 22px 50px -18px rgba(15,35,93,.45);z-index:30;overflow:hidden;max-height:300px;overflow-y:auto}.ib-mi{padding:9px 13px;cursor:pointer;display:flex;flex-direction:column;gap:1px}.ib-mi.on,.ib-mi:hover{background:var(--bg)}.ib-mi b{font-size:13px;color:var(--navy)}.ib-mi span{font-size:11px;color:var(--muted)}';
    }

    public static function block_editor($key){
        $blocks = self::blocks_of($key);
        $json = wp_json_encode($blocks ? $blocks : []);
        ob_start(); ?>
        <div class="card"><h2>➕ Add content to this page</h2>
          <p class="hint">Pick a <b>ready-made section</b> below (the easiest way), or add one element at a time. Drag <b>⋮⋮</b> to move things, click <b>✕</b> to remove. Everything already matches your brand colours &amp; fonts.</p>
          <div id="ibAuto" class="ib-auto" style="display:none"></div>
          <div class="ib-etools"><button type="button" id="ibUndo" class="ib-etool" disabled>&#8630; Undo</button><button type="button" id="ibRedo" class="ib-etool" disabled>&#8631; Redo</button><button type="button" id="ibPaste" class="ib-etool">&#128203; Paste block</button></div>
          <div id="ibList" class="ib-list"></div>
          <div class="ib-guide-step"><span class="ib-stepn">★</span> Start from a full page or article design <small>(loads a complete layout with demo text you can edit)</small></div>
          <div id="ibPageTpl"></div>
          <div class="ib-guide-step"><span class="ib-stepn">1</span> Start with a ready-made section <small>(easiest — comes pre-designed)</small></div>
          <div class="ib-tpl"><button type="button" class="ib-tplbtn" data-tpl="hero-navy">Hero &middot; navy</button><button type="button" class="ib-tplbtn" data-tpl="hero-light">Hero &middot; light</button><button type="button" class="ib-tplbtn" data-tpl="cta">CTA band</button><button type="button" class="ib-tplbtn" data-tpl="features">Feature cards</button><button type="button" class="ib-tplbtn" data-tpl="body">Body text</button><button type="button" class="ib-tplbtn" data-tpl="quote">Highlight / quote</button><button type="button" class="ib-tplbtn" data-tpl="imgtext">Image + text</button><button type="button" class="ib-tplbtn" data-tpl="imgleft">Image left + text</button><button type="button" class="ib-tplbtn" data-tpl="imgright">Text + image right</button><button type="button" class="ib-tplbtn" data-tpl="stats">Stats band</button></div>
          <div class="ib-guide-step"><span class="ib-stepn">★</span> Your saved sections <small>(tap ★ on any block to save it here for reuse)</small></div>
          <div class="ib-tpl" id="ibSaved"></div>
          <div class="ib-guide-step"><span class="ib-stepn">2</span> Or add one element at a time</div>
          <div class="ib-add">
            <button type="button" class="ib-addbtn" data-t="section">＋ Section</button><button type="button" class="ib-addbtn" data-t="heading">＋ Heading</button>
            <button type="button" class="ib-addbtn" data-t="text">＋ Text</button>
            <button type="button" class="ib-addbtn" data-t="image">＋ Image</button>
            <button type="button" class="ib-addbtn" data-t="button">＋ Button</button>
            <button type="button" class="ib-addbtn" data-t="video">＋ Video</button>
            <button type="button" class="ib-addbtn" data-t="cards">＋ Cards</button><button type="button" class="ib-addbtn" data-t="stats">＋ Stats</button>
            <button type="button" class="ib-addbtn" data-t="divider">＋ Divider</button>
            <button type="button" class="ib-addbtn" data-t="spacer">＋ Spacer</button><button type="button" class="ib-addbtn" data-t="columns">＋ Columns</button><button type="button" class="ib-addbtn" data-t="accordion">＋ Accordion</button><button type="button" class="ib-addbtn" data-t="tabs">＋ Tabs</button><button type="button" class="ib-addbtn" data-t="testimonial">＋ Testimonial</button><button type="button" class="ib-addbtn" data-t="gallery">＋ Gallery</button><button type="button" class="ib-addbtn" data-t="iconlist">＋ Icon list</button><button type="button" class="ib-addbtn" data-t="pricing">＋ Pricing</button><button type="button" class="ib-addbtn" data-t="form">＋ Form</button>
          </div>
          <div class="ib-slash"><input type="text" id="ibSlash" placeholder="Advanced: type  /  here to quickly insert something" autocomplete="off"><div id="ibMenu" class="ib-menu" style="display:none"></div></div>
          <textarea name="blocks_json" id="ibJson" style="display:none"></textarea>
        </div>
        <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet"><script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
        <script>
        (function(){
          var initial = <?php echo $json; ?>; if(!Array.isArray(initial)) initial=[];
          var IBFORMS = <?php echo wp_json_encode(self::available_forms()); ?>; if(!Array.isArray(IBFORMS)) IBFORMS=[];
          var IBICONS = <?php echo wp_json_encode(self::icon_labels()); ?>; if(!Array.isArray(IBICONS)) IBICONS=[];
          function iconSel(v){var o='<option value="">\u2014 none \u2014</option>';IBICONS.forEach(function(i){o+='<option value="'+i.k+'"'+(v===i.k?' selected':'')+'>'+i.label+'</option>';});return '<select data-k="icon">'+o+'</select>';}
          var IBPK = <?php echo wp_json_encode($key); ?>;
          var IBTPL = <?php echo wp_json_encode(self::page_templates()); ?>; if(!IBTPL||typeof IBTPL!=='object') IBTPL={pages:[],articles:[]};
          var list=document.getElementById('ibList'), uid=0;
          var history=[],hpos=-1,restoring=false,snapTimer=null,dirty=false;
          function esc(s){return (s==null?'':(''+s)).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
          function mdToHtml(t){if(!t)return '';t=String(t);if(/<(p|br|ul|ol|li|h[1-6]|strong|em|div|span|blockquote)\b/i.test(t))return t;function e(x){return x.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}function inl(x){x=e(x);x=x.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g,'<a href="$2" target="_blank">$1</a>');x=x.replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>');x=x.replace(/(^|[^*])\*([^*]+)\*(?!\*)/g,'$1<em>$2</em>');return x;}var lines=t.split(/\r\n|\r|\n/),out='',il=false;for(var i=0;i<lines.length;i++){var ln=lines[i];if(/^\s*[-*]\s+/.test(ln)){if(!il){out+='<ul>';il=true;}out+='<li>'+inl(ln.replace(/^\s*[-*]\s+/,''))+'</li>';}else{if(il){out+='</ul>';il=false;}if(ln.trim()!=='')out+='<p>'+inl(ln)+'</p>';}}if(il)out+='</ul>';return out;}
          function fld(l,i){return '<label>'+l+'</label>'+i;}
          function o(v,cur){return '<option value="'+v+'"'+(v==cur?' selected':'')+'>'+v+'</option>';}
          function al(a,off){return '<select data-k="align">'+o('left',a)+o('center',a)+o('right',a)+'</select> <input class="ib-off" type="range" data-k="offset" min="-45" max="45" value="'+(off||0)+'" title="Nudge position">';}
          function advPanel(b){b=b||{};function sel(k,opts,cur){var h='<select data-k="'+k+'">';opts.forEach(function(op){h+='<option value="'+op[0]+'"'+(op[0]==(cur||'')?' selected':'')+'>'+op[1]+'</option>';});return h+'</select>';}return '<details class="ib-adv"><summary>Spacing &amp; effects</summary><div class="ib-set">'+fld('Space above',sel('mtop',[['','default'],['s','small'],['m','medium'],['l','large']],b.mtop))+fld('Space below',sel('mbot',[['','default'],['s','small'],['m','medium'],['l','large']],b.mbot))+fld('Animation',sel('anim',[['','none'],['up','fade up'],['in','fade in'],['zoom','zoom in']],b.anim))+fld('Text size',sel('fsize',[['','default'],['s','small'],['l','large'],['xl','extra large']],b.fsize))+fld('Weight',sel('weight',[['','default'],['n','normal'],['m','medium'],['b','bold']],b.weight))+fld('On phones',sel('hidem',[['','show'],['1','hide']],b.hidem))+'</div></details>';}
          function initQuillHost(host){if(!host||host.__q)return;var src=host.nextElementSibling;if(!src||!src.classList||!src.classList.contains('ib-quill-src'))return;if(typeof Quill==='undefined'){src.style.display='block';src.rows=6;return;}var q=new Quill(host,{theme:'snow',placeholder:'Type here…',modules:{toolbar:[[{font:[]},{size:['small',false,'large','huge']}],[{header:[2,3,4,false]}],['bold','italic','underline','strike'],[{color:[]},{background:[]}],[{script:'sub'},{script:'super'}],[{list:'ordered'},{list:'bullet'}],[{indent:'-1'},{indent:'+1'}],[{align:[]}],['blockquote','code-block'],['link','image'],['clean']]}});q.getModule('toolbar').addHandler('image',function(){var url=prompt('Image URL (paste a link to an image):','https://');if(url){var r=q.getSelection(true);q.insertEmbed(r?r.index:0,'image',url,'user');}});if(src.value){try{q.clipboard.dangerouslyPasteHTML(src.value);}catch(e){q.root.innerHTML=src.value;}}q.on('text-change',function(){src.value=q.root.innerHTML;if(typeof scheduleSnap==='function')scheduleSnap();});host.__q=q;}
          function initQuill(c){var host=c.querySelector('.ib-quill-host');if(host)initQuillHost(host);}
          function card(b){
            b=b||{}; var id='blk'+(++uid), t=b.type;
            var c=document.createElement('div'); c.className='ib-block'; c.dataset.id=id; c.dataset.type=t;
            var body='';
            if(t=='heading') body=fld('Heading text','<input data-k="text" value="'+esc(b.text)+'">')+'<div class="ib-set">'+fld('Size','<select data-k="size">'+o('h2',b.size||'h2')+o('h3',b.size)+'</select>')+fld('Align',al(b.align||'left',b.offset))+'</div>';
            else if(t=='text') body='<div class="ib-quill-host"></div><textarea data-k="html" class="ib-quill-src" style="display:none">'+esc(b.html||mdToHtml(b.text||''))+'</textarea>';
            else if(t=='image') body=(b.url?'<img class="ib-prev" src="'+esc(b.url)+'">':'')+fld('Image URL','<input data-k="url" value="'+esc(b.url)+'">')+fld('…or upload','<input type="file" accept="image/*" class="ib-file">')+'<div class="ib-set">'+fld('Width','<select data-k="width">'+o('s',b.width)+o('m',b.width)+o('full',b.width||'full')+'</select>')+fld('Custom width (px)','<input data-k="wpx" type="number" min="0" value="'+esc(b.wpx||'')+'" placeholder="auto">')+fld('Align',al(b.align||'center',b.offset))+fld('Rounded','<select data-k="rounded"><option value="">no</option><option value="1"'+(b.rounded?' selected':'')+'>yes</option></select>')+'</div>';
            else if(t=='button') body=fld('Button label','<input data-k="label" value="'+esc(b.label)+'">')+fld('Link URL','<input data-k="url" value="'+esc(b.url)+'">')+'<div class="ib-set">'+fld('Style','<select data-k="style">'+o('primary',b.style||'primary')+o('gold',b.style)+o('ghost',b.style)+'</select>')+fld('Icon',iconSel(b.icon))+fld('Align',al(b.align||'left',b.offset))+'</div>';
            else if(t=='video') body=fld('YouTube link or MP4 URL','<input data-k="url" value="'+esc(b.url)+'">');
            else if(t=='cards'){ var it=(b.items||[]).map(function(i){return (i.title||'')+' :: '+(i.text||'')}).join('\n'); body='<div class="ib-set">'+fld('Columns','<select data-k="cols">'+o('2',b.cols)+o('3',b.cols||'3')+'</select>')+'</div>'+fld('Cards (one per line — Title :: description)','<textarea data-k="items" style="min-height:90px">'+esc(it)+'</textarea>'); }
            else if(t=='stats'){ var st=(b.items||[]).map(function(i){return (i.num||'')+' :: '+(i.label||'')}).join('\n'); body=fld('Stats (one per line \u2014 Number :: Label)','<textarea data-k="items" style="min-height:80px">'+esc(st)+'</textarea>'); }else if(t=='spacer') body='<div class="ib-set">'+fld('Height','<select data-k="size">'+o('s',b.size)+o('m',b.size||'m')+o('l',b.size)+'</select>')+'</div>';
            else if(t=='divider') body='<div class="hint">A thin horizontal line.</div>';else if(t=='section') body='<div class="ib-set">'+fld('Background color','<input data-k="bg" type="color" value="'+(b.bg||'#0f235d')+'">')+fld('Text color','<input data-k="color" type="color" value="'+(b.color||'#ffffff')+'">')+fld('Gradient background','<select data-k="grad"><option value="">off</option><option value="1"'+(b.grad?' selected':'')+'>on</option></select>')+fld('Gradient 2nd colour','<input data-k="bg2" type="color" value="'+(b.bg2||'#8b0000')+'">')+fld('Padding','<select data-k="pad">'+o('s',b.pad)+o('m',b.pad||'m')+o('l',b.pad)+'</select>')+fld('Layout','<select data-k="layout"><option value="stack"'+(!b.layout||b.layout=='stack'?' selected':'')+'>Stacked</option><option value="split-left"'+(b.layout=='split-left'?' selected':'')+'>Image left + content</option><option value="split-right"'+(b.layout=='split-right'?' selected':'')+'>Image right + content</option></select>')+fld('Background image (URL)','<input data-k="bgimg" value="'+esc(b.bgimg||'')+'" placeholder="paste image URL, optional">')+fld('Background video (MP4 URL)','<input data-k="bgvid" value="'+esc(b.bgvid||'')+'" placeholder="optional .mp4">')+fld('Overlay darkness (keeps text readable)','<input type="range" data-k="overlay" min="0" max="100" value="'+(b.overlay||0)+'">')+'</div><div class="ib-slabel">Elements inside this section</div><div class="ib-slist"></div><div class="ib-sadd"><button type="button" class="ib-saddbtn" data-t="heading">＋ Headline</button><button type="button" class="ib-saddbtn" data-t="text">＋ Body</button><button type="button" class="ib-saddbtn" data-t="button">＋ Button</button><button type="button" class="ib-saddbtn" data-t="image">＋ Image</button><button type="button" class="ib-saddbtn" data-t="video">＋ Embed/Video</button><button type="button" class="ib-saddbtn" data-t="cards">＋ Cards</button><button type="button" class="ib-saddbtn" data-t="stats">＋ Stats</button></div>';
            else if(t=='columns') body='<div class="ib-set">'+fld('Columns','<select data-k="cols">'+o('2',b.cols||'2')+o('3',b.cols)+o('4',b.cols)+'</select>')+fld('Align',al(b.align||'left',b.offset))+'</div><div class="ib-slabel">Items (each item becomes one column)</div><div class="ib-slist"></div><div class="ib-sadd"><button type="button" class="ib-saddbtn" data-t="heading">＋ Heading</button><button type="button" class="ib-saddbtn" data-t="text">＋ Text</button><button type="button" class="ib-saddbtn" data-t="image">＋ Image</button><button type="button" class="ib-saddbtn" data-t="button">＋ Button</button><button type="button" class="ib-saddbtn" data-t="iconlist">＋ Icon list</button></div>';
            else if(t=='accordion'){var accT=(b.items||[]).map(function(i){return (i.q||'')+' :: '+(i.a||'');}).join('\n');body=fld('FAQ / accordion (one per line — Question :: Answer)','<textarea data-k="items" style="min-height:120px" placeholder="How long does it take? :: About two weeks.">'+esc(accT)+'</textarea>');}
            else if(t=='tabs'){var tbT=(b.items||[]).map(function(i){return (i.title||'')+' :: '+(i.text||'');}).join('\n');body=fld('Tabs (one per line — Tab title :: Tab content)','<textarea data-k="items" style="min-height:120px" placeholder="Overview :: What we do...">'+esc(tbT)+'</textarea>');}
            else if(t=='testimonial') body=fld('Quote','<textarea data-k="quote" style="min-height:70px">'+esc(b.quote)+'</textarea>')+'<div class="ib-set">'+fld('Name','<input data-k="name" value="'+esc(b.name)+'">')+fld('Role / company','<input data-k="role" value="'+esc(b.role)+'">')+fld('Align',al(b.align||'left',b.offset))+'</div>'+(b.avatar?'<img class="ib-prev" src="'+esc(b.avatar)+'">':'')+fld('Photo URL (optional)','<input data-k="avatar" value="'+esc(b.avatar)+'">');
            else if(t=='gallery'){var glT=(b.images||[]).join('\n');body='<div class="ib-set">'+fld('Columns','<select data-k="cols">'+o('2',b.cols)+o('3',b.cols||'3')+o('4',b.cols)+'</select>')+'</div>'+fld('Image URLs (one per line)','<textarea data-k="images" style="min-height:110px" placeholder="https://example.com/photo.jpg">'+esc(glT)+'</textarea>');}
            else if(t=='iconlist'){var icT=(b.items||[]).map(function(i){return (i.icon||'')+' :: '+(i.text||'');}).join('\n');body=fld('Icon list (one per line — Emoji :: text)','<textarea data-k="items" style="min-height:110px" placeholder="🌱 :: Sustainable sourcing">'+esc(icT)+'</textarea>');}
            else if(t=='pricing'){var prT=(b.plans||[]).map(function(p){return (p.name||'')+' :: '+(p.price||'')+' :: '+((p.features||[]).join('; '))+' :: '+(p.cta||'')+' :: '+(p.url||'');}).join('\n');body=fld('Pricing plans — one per line: Name :: Price :: Feature; Feature; Feature :: Button :: link','<textarea data-k="plans" style="min-height:130px" placeholder="Starter :: $99/mo :: 3 sessions; Email support :: Choose plan :: #">'+esc(prT)+'</textarea>');}
            else if(t=='form'){var fopts='<option value="">— choose a form —</option>';(window.IBFORMS||[]).forEach(function(f){fopts+='<option value="'+esc(f.sc)+'"'+(b.shortcode===f.sc?' selected':'')+'>'+esc(f.label)+'</option>';});body=fld('Choose a form to show','<select data-k="shortcode">'+fopts+'</select>')+'<p class="hint" style="margin-top:8px">These come from your Contact Form 7 &amp; Newsletter plugins. To create new forms, use the main WordPress admin.</p>';}
            else if(t=='richtext'){body='<div class="ib-quill-host"></div><textarea data-k="html" class="ib-quill-src" style="display:none">'+esc(b.html||'')+'</textarea>';}
            body=body+advPanel(b);
            c.innerHTML='<div class="ib-bhead"><span class="ib-grip">⋮⋮</span><b>'+t+'</b><button type="button" class="ib-up" title="Move up">▲</button><button type="button" class="ib-down" title="Move down">▼</button><button type="button" class="ib-save" title="Save for reuse">★</button><button type="button" class="ib-dup" title="Duplicate">⧉</button><button type="button" class="ib-copy" title="Copy (paste on any page)">⎘</button><button type="button" class="ib-del" title="Delete">✕</button></div><div class="ib-bbody">'+body+'</div>';
            c.querySelector('.ib-del').onclick=function(){c.remove();snapshot();};var _up=c.querySelector('.ib-up');if(_up)_up.onclick=function(){var p=c.previousElementSibling;if(p&&p.classList.contains('ib-block')){c.parentNode.insertBefore(c,p);snapshot();}};var _dn=c.querySelector('.ib-down');if(_dn)_dn.onclick=function(){var n=c.nextElementSibling;if(n&&n.classList.contains('ib-block')){c.parentNode.insertBefore(n,c);snapshot();}};var _dup=c.querySelector('.ib-dup');if(_dup)_dup.onclick=function(){var arr=serist(c.parentNode),kids=c.parentNode.querySelectorAll(':scope > .ib-block'),idx=Array.prototype.indexOf.call(kids,c),data=arr[idx];if(!data)return;var el=card(JSON.parse(JSON.stringify(data)));c.parentNode.insertBefore(el,c.nextSibling);el.scrollIntoView({behavior:'smooth',block:'center'});snapshot();};var _sv=c.querySelector('.ib-save');if(_sv)_sv.onclick=function(){var nm=prompt('Save this to reuse later. Name it:',t);if(!nm)return;var arr=[];try{arr=JSON.parse(localStorage.getItem('ibSaved')||'[]');}catch(e){}arr.push({name:nm,block:serOne(c)});try{localStorage.setItem('ibSaved',JSON.stringify(arr));}catch(e){}renderSaved();};var _cp=c.querySelector('.ib-copy');if(_cp)_cp.onclick=function(){var arr=serist(c.parentNode),kids=c.parentNode.querySelectorAll(':scope > .ib-block'),idx=Array.prototype.indexOf.call(kids,c);try{localStorage.setItem('ibClip',JSON.stringify(arr[idx]));_cp.textContent='\u2713';setTimeout(function(){_cp.textContent='\u2398';},1000);}catch(e){}};
            if(t=='richtext'||t=='text'){initQuill(c);}if(false){var _tb=c.querySelector('.ib-rte-tb'),_ta=c.querySelector('[data-k="text"]');if(_tb&&_ta){_tb.querySelectorAll('button').forEach(function(bn){bn.onclick=function(e){e.preventDefault();_ta.focus();var st=_ta.selectionStart,en=_ta.selectionEnd,v=_ta.value,sel=v.slice(st,en),ins;if(bn.dataset.wrap){var w=bn.dataset.wrap;ins=w+(sel||'text')+w;}else if(bn.dataset.link){var u=prompt('Link URL:','https://');if(!u)return;ins='['+(sel||'link text')+']('+u+')';}else if(bn.dataset.bullet){ins=(sel||'List item').split('\n').map(function(l){return '- '+l;}).join('\n');}else return;_ta.value=v.slice(0,st)+ins+v.slice(en);_ta.selectionStart=st;_ta.selectionEnd=st+ins.length;_ta.focus();};});}}
            if(t=='section'||t=='columns'){var slist=c.querySelector('.ib-slist');(b.children||[]).forEach(function(ch){slist.appendChild(card(ch));});c.querySelectorAll('.ib-saddbtn').forEach(function(bn){bn.onclick=function(){var el=card({type:bn.dataset.t});slist.appendChild(el);el.scrollIntoView({behavior:'smooth',block:'center'});snapshot();};});if(window.Sortable)new Sortable(slist,{handle:'.ib-grip',animation:150,group:'ibn',onEnd:function(){snapshot();}});}
            return c;
          }
          initial.forEach(function(b){ list.appendChild(card(b)); });
          document.querySelectorAll('.ib-quill-host').forEach(initQuillHost);
          document.querySelectorAll('.ib-addbtn').forEach(function(btn){ btn.onclick=function(){ var el=card({type:btn.dataset.t}); list.appendChild(el); el.scrollIntoView({behavior:'smooth',block:'center'}); snapshot(); }; });
          var TEMPLATES={'hero-navy':{type:'section',bg:'#0f235d',color:'#ffffff',pad:'l',children:[{type:'heading',size:'h2',align:'center',text:'Your compelling headline goes here'},{type:'text',align:'center',text:'A short supporting line that explains the value in one sentence.'},{type:'button',align:'center',style:'gold',label:'Get Started',url:'#'}]},'hero-light':{type:'section',bg:'#f5f5f5',color:'#16203a',pad:'l',children:[{type:'heading',size:'h2',align:'center',text:'Your headline here'},{type:'text',align:'center',text:'A short supporting subheadline.'},{type:'button',align:'center',style:'primary',label:'Learn More',url:'#'}]},'cta':{type:'section',bg:'#0f235d',color:'#ffffff',pad:'m',children:[{type:'heading',size:'h2',align:'center',text:'Ready to get started?'},{type:'text',align:'center',text:'One line that nudges the visitor to act.'},{type:'button',align:'center',style:'gold',label:'Book a Discovery Call',url:'#'}]},'features':{type:'section',bg:'#ffffff',color:'#16203a',pad:'m',children:[{type:'heading',size:'h2',align:'center',text:'What we offer'},{type:'cards',cols:3,items:[{title:'Feature one',text:'Short description of this feature.'},{title:'Feature two',text:'Short description of this feature.'},{title:'Feature three',text:'Short description of this feature.'}]}]},'body':{type:'section',bg:'#ffffff',color:'#16203a',pad:'m',children:[{type:'heading',size:'h2',align:'left',text:'Section heading'},{type:'text',align:'left',text:'Write your paragraph content here. Good for explanations, about text, and details.'}]},'quote':{type:'section',bg:'#faf8f3',color:'#0f235d',pad:'m',children:[{type:'text',align:'center',text:'\u201cA short, powerful quote or highlighted statement goes right here.\u201d'}]},'imgtext':{type:'section',bg:'#ffffff',color:'#16203a',pad:'m',children:[{type:'image',url:'',width:'full',align:'center'},{type:'heading',size:'h3',align:'center',text:'Add your heading'},{type:'text',align:'center',text:'And a short description below the image.'}]},'imgleft':{type:'section',bg:'#ffffff',color:'#16203a',pad:'m',layout:'split-left',children:[{type:'image',url:'',width:'full',align:'center'},{type:'heading',size:'h3',align:'left',text:'Headline beside the image'},{type:'text',align:'left',text:'Describe the point here. The image sits on the left, this content on the right.'},{type:'button',align:'left',style:'primary',label:'Learn more',url:'#'}]},'imgright':{type:'section',bg:'#faf8f3',color:'#16203a',pad:'m',layout:'split-right',children:[{type:'image',url:'',width:'full',align:'center'},{type:'heading',size:'h3',align:'left',text:'Content with the image on the right'},{type:'text',align:'left',text:'Your text is on the left, the image on the right.'},{type:'button',align:'left',style:'primary',label:'Learn more',url:'#'}]},'stats':{type:'section',bg:'#0f235d',color:'#ffffff',pad:'m',children:[{type:'heading',size:'h2',align:'center',text:'Our impact'},{type:'stats',items:[{num:'20+',label:'Years experience'},{num:'4',label:'Advisory systems'},{num:'SDG2',label:'Aligned'}]}]}};
          document.querySelectorAll('.ib-tplbtn').forEach(function(btn){ btn.onclick=function(){ var t=TEMPLATES[btn.dataset.tpl]; if(!t)return; var el=card(JSON.parse(JSON.stringify(t))); list.appendChild(el); el.scrollIntoView({behavior:'smooth',block:'center'}); snapshot(); }; });
          var TYPES=[{t:'heading',l:'Heading',d:'Section title'},{t:'text',l:'Text',d:'Rich text editor'},{t:'image',l:'Image',d:'Upload or paste a URL'},{t:'button',l:'Button',d:'Link + style'},{t:'video',l:'Video',d:'YouTube or MP4'},{t:'cards',l:'Cards',d:'2 or 3 columns'},{t:'stats',l:'Stats',d:'Numbers row'},{t:'divider',l:'Divider',d:'Horizontal line'},{t:'spacer',l:'Spacer',d:'Empty space'},{t:'columns',l:'Columns',d:'2–4 side by side'},{t:'accordion',l:'Accordion / FAQ',d:'Expandable Q&A'},{t:'tabs',l:'Tabs',d:'Switchable panels'},{t:'testimonial',l:'Testimonial',d:'Quote + person'},{t:'gallery',l:'Gallery',d:'Image grid + lightbox'},{t:'iconlist',l:'Icon list',d:'Emoji + text points'},{t:'pricing',l:'Pricing',d:'Plan comparison'},{t:'form',l:'Form',d:'Contact / newsletter'},{t:'section',l:'Section',d:'Container with its own colours'}];
          var menu=document.getElementById('ibMenu'),sinp=document.getElementById('ibSlash'),mSel=0,mFilt=TYPES,mField=null,mBlock=null;
          function isTextField(f){if(!f)return false;if(f.tagName==='TEXTAREA')return !!(f.closest&&f.closest('.pbpanel'));if(f.tagName==='INPUT'&&f.getAttribute('data-k')==='text')return true;return false;}
          function lineQuery(f){var v=f.value,c=(f.selectionStart!=null?f.selectionStart:v.length),u=v.slice(0,c),m=u.match(/(^|\s)\/([a-z]*)$/i);return m?{q:m[2].toLowerCase(),start:c-(m[2].length+1),end:c}:null;}
          function place(f){var r=f.getBoundingClientRect();menu.style.position='fixed';menu.style.top=(r.bottom+4)+'px';menu.style.left=r.left+'px';menu.style.width=Math.max(r.width,220)+'px';menu.style.right='auto';}
          function subseq(q,s){var i=0;for(var j=0;j<s.length&&i<q.length;j++){if(s.charAt(j)===q.charAt(i))i++;}return i===q.length;}
          function render(q){mFilt=TYPES.filter(function(x){var ln=x.l.toLowerCase();return q===''||ln.indexOf(q)>=0||x.t.indexOf(q)>=0||subseq(q,ln)||subseq(q,x.t);});if(!mFilt.length){menu.style.display='none';return false;}mSel=0;menu.innerHTML=mFilt.map(function(x,i){return '<div class="ib-mi'+(i===0?' on':'')+'" data-t="'+x.t+'"><b>'+x.l+'</b><span>'+x.d+'</span></div>';}).join('');menu.style.display='block';menu.querySelectorAll('.ib-mi').forEach(function(el){el.onmousedown=function(ev){ev.preventDefault();pick(el.getAttribute('data-t'));};});return true;}
          function openFor(f,q){mField=f;mBlock=(f!==sinp&&f.closest)?f.closest('.ib-block'):null;if(render(q))place(f);}
          function pick(t){var el=card({type:t});if(mBlock&&mField&&mField!==sinp){var lq=lineQuery(mField),after='';if(lq){var v=mField.value;after=v.slice(lq.end);mField.value=v.slice(0,lq.start);}mBlock.parentNode.insertBefore(el,mBlock.nextSibling);if(after&&after.replace(/^\s+/,'')!==''){var el2=card({type:'text'});var t2=el2.querySelector('[data-k="text"]');if(t2)t2.value=after.replace(/^\s+/,'');el.parentNode.insertBefore(el2,el.nextSibling);}}else if(mField&&mField!==sinp){var lq2=lineQuery(mField);if(lq2){mField.value=mField.value.slice(0,lq2.start)+mField.value.slice(lq2.end);}list.appendChild(el);}else{list.appendChild(el);if(sinp)sinp.value='';}menu.style.display='none';mField=null;mBlock=null;var fc=el.querySelector('input,textarea,select');if(fc)fc.focus();if(typeof snapshot==='function')snapshot();}
          function navKey(e){if(menu.style.display==='none')return;var items=menu.querySelectorAll('.ib-mi');if(e.key==='ArrowDown'){e.preventDefault();mSel=(mSel+1)%items.length;}else if(e.key==='ArrowUp'){e.preventDefault();mSel=(mSel-1+items.length)%items.length;}else if(e.key==='Enter'){e.preventDefault();if(mFilt[mSel])pick(mFilt[mSel].t);return;}else if(e.key==='Escape'){menu.style.display='none';return;}else return;items.forEach(function(x,i){x.classList.toggle('on',i===mSel);});}
          if(sinp){sinp.addEventListener('input',function(){if(sinp.value.charAt(0)==='/')openFor(sinp,sinp.value.slice(1).toLowerCase());else if(mField===sinp)menu.style.display='none';});sinp.addEventListener('keydown',navKey);}
          document.addEventListener('input',function(e){if(isTextField(e.target)){var lq=lineQuery(e.target);if(lq)openFor(e.target,lq.q);else if(mField===e.target)menu.style.display='none';}});
          document.addEventListener('keydown',function(e){if(isTextField(e.target)&&mField===e.target)navKey(e);},true);
          window.addEventListener('scroll',function(){if(menu.style.display!=='none'&&mField)place(mField);},true);
          document.addEventListener('click',function(e){if(!e.target.closest('.ib-menu')&&e.target!==sinp&&!isTextField(e.target))menu.style.display='none';});
          if(window.Sortable) new Sortable(list,{handle:'.ib-grip',animation:150,onEnd:function(){snapshot();}});
          function serOne(c){var arr=serist(c.parentNode),kids=c.parentNode.querySelectorAll(':scope > .ib-block'),idx=Array.prototype.indexOf.call(kids,c);return arr[idx];}
          function renderSaved(){var box=document.getElementById('ibSaved');if(!box)return;var arr=[];try{arr=JSON.parse(localStorage.getItem('ibSaved')||'[]');}catch(e){}box.innerHTML='';if(!arr.length){box.innerHTML='<span class="ib-empty">Nothing saved yet.</span>';return;}arr.forEach(function(it,i){var b=document.createElement('button');b.type='button';b.className='ib-tplbtn';b.innerHTML=esc(it.name)+' <span class="ib-sx" data-i="'+i+'">\u00d7</span>';b.onclick=function(e){if(e.target&&e.target.classList.contains('ib-sx')){e.stopPropagation();arr.splice(i,1);try{localStorage.setItem('ibSaved',JSON.stringify(arr));}catch(err){}renderSaved();return;}var el=card(JSON.parse(JSON.stringify(it.block)));list.appendChild(el);el.scrollIntoView({behavior:'smooth',block:'center'});snapshot();};box.appendChild(b);});}
          function updEtools(){var u=document.getElementById('ibUndo'),r=document.getElementById('ibRedo');if(u)u.disabled=(hpos<=0);if(r)r.disabled=(hpos>=history.length-1);}
          function snapshot(){if(restoring)return;var st;try{st=JSON.stringify(serist(list));}catch(e){return;}if(history[hpos]===st)return;history=history.slice(0,hpos+1);history.push(st);if(history.length>80)history.shift();hpos=history.length-1;dirty=(hpos>0);updEtools();}
          function scheduleSnap(){dirty=true;if(snapTimer)clearTimeout(snapTimer);snapTimer=setTimeout(snapshot,650);}
          function restoreState(st){restoring=true;list.innerHTML='';try{JSON.parse(st).forEach(function(b){list.appendChild(card(b));});}catch(e){}restoring=false;}
          function doUndo(){if(hpos>0){hpos--;restoreState(history[hpos]);updEtools();}}
          function doRedo(){if(hpos<history.length-1){hpos++;restoreState(history[hpos]);updEtools();}}
          (function(){var u=document.getElementById('ibUndo'),r=document.getElementById('ibRedo'),p=document.getElementById('ibPaste');if(u)u.onclick=doUndo;if(r)r.onclick=doRedo;if(p)p.onclick=function(){var d;try{d=localStorage.getItem('ibClip');}catch(e){}if(!d){alert('Nothing copied yet. Tap the \u2398 copy icon on a block first \u2014 then Paste here (works across pages).');return;}try{var el=card(JSON.parse(d));list.appendChild(el);el.scrollIntoView({behavior:'smooth',block:'center'});snapshot();}catch(e){}};
          list.addEventListener('input',scheduleSnap);list.addEventListener('change',function(){snapshot();});
          document.addEventListener('keydown',function(e){var tag=(e.target&&e.target.tagName)||'';var typing=/^(INPUT|TEXTAREA|SELECT)$/.test(tag)||(e.target&&e.target.isContentEditable);if((e.ctrlKey||e.metaKey)&&(e.key==='z'||e.key==='Z')&&!e.shiftKey){if(!typing){e.preventDefault();doUndo();}}else if((e.ctrlKey||e.metaKey)&&((e.key==='y'||e.key==='Y')||((e.key==='z'||e.key==='Z')&&e.shiftKey))){if(!typing){e.preventDefault();doRedo();}}});
          window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
          snapshot();renderSaved();})();
          function loadTemplate(blocks){ if(!blocks||!blocks.length)return; if(list.children.length && !confirm('Load this design? It replaces what is on this page now. You can Undo (Ctrl+Z) afterwards.')) return; list.innerHTML=''; blocks.forEach(function(b){ list.appendChild(card(JSON.parse(JSON.stringify(b)))); }); snapshot(); var top=document.getElementById('ibList'); if(top)top.scrollIntoView({behavior:'smooth',block:'start'}); }
          (function(){ var box=document.getElementById('ibPageTpl'); if(!box||typeof IBTPL==='undefined'||!IBTPL) return; function grp(title,arr){ if(!arr||!arr.length)return; var lab=document.createElement('div'); lab.className='ib-tplgrp'; lab.textContent=title; box.appendChild(lab); var row=document.createElement('div'); row.className='ib-tpl'; arr.forEach(function(t){ var b=document.createElement('button'); b.type='button'; b.className='ib-tplbtn ib-tplbig'; b.innerHTML=esc(t.name)+'<span class="ib-tpldesc">'+esc(t.desc||'')+'</span>'; b.onclick=function(){ loadTemplate(t.blocks); }; row.appendChild(b); }); box.appendChild(row); } grp('Full page designs', IBTPL.pages); grp('Article / blog designs', IBTPL.articles); })();
          (function(){var key='ibAuto_'+IBPK,raw;try{raw=localStorage.getItem(key);}catch(e){}var box=document.getElementById('ibAuto');function clearAuto(){try{localStorage.removeItem(key);}catch(e){}}if(raw){var obj;try{obj=JSON.parse(raw);}catch(e){}if(obj&&obj.d&&JSON.stringify(obj.d)!==JSON.stringify(initial)){if(box){box.style.display='block';box.innerHTML='<b>Unsaved changes recovered</b> from your last visit to this page. <button type="button" id="ibAutoR" class="ib-etool">Restore them</button> <button type="button" id="ibAutoX" class="ib-etool">Discard</button>';document.getElementById('ibAutoR').onclick=function(){restoring=true;list.innerHTML='';obj.d.forEach(function(b){list.appendChild(card(b));});restoring=false;box.style.display='none';snapshot();};document.getElementById('ibAutoX').onclick=function(){clearAuto();box.style.display='none';};}}}setInterval(function(){if(dirty){try{localStorage.setItem(key,JSON.stringify({t:Date.now(),d:serist(list)}));}catch(e){}}},4000);var _f=list.closest('form');if(_f)_f.addEventListener('submit',clearAuto);})();
          var form=list.closest('form');
          function serist(le){var out=[];le.querySelectorAll(':scope > .ib-block').forEach(function(c){var ob={type:c.dataset.type};c.querySelectorAll('[data-k]').forEach(function(f){if(f.closest('.ib-block')===c)ob[f.dataset.k]=f.value;});var file=c.querySelector('.ib-file');if(file&&file.closest('.ib-block')===c){file.name='ibfile_'+c.dataset.id;ob._id=c.dataset.id;}if(ob.type=='cards'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {title:(p[0]||'').trim(),text:(p[1]||'').trim()};});}if(ob.type=='stats'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {num:(p[0]||'').trim(),label:(p[1]||'').trim()};});}if(ob.type=='richtext'){var _re=c.querySelector('.ib-rte-edit');if(_re&&_re.closest('.ib-block')===c)ob.html=_re.innerHTML;}if(ob.type=='section'||ob.type=='columns'){var sl=c.querySelector('.ib-slist');ob.children=(sl&&sl.closest('.ib-block')===c)?serist(sl):[];}if(ob.type=='accordion'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {q:(p[0]||'').trim(),a:(p.slice(1).join('::')||'').trim()};});}if(ob.type=='tabs'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {title:(p[0]||'').trim(),text:(p.slice(1).join('::')||'').trim()};});}if(ob.type=='iconlist'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {icon:(p[0]||'').trim(),text:(p.slice(1).join('::')||'').trim()};});}if(ob.type=='gallery'){ob.images=(ob.images||'').split('\n').map(function(l){return l.trim();}).filter(function(l){return l;});}if(ob.type=='pricing'){ob.plans=(ob.plans||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');var feats=(p[2]||'').split(';').map(function(x){return x.trim();}).filter(function(x){return x;});return {name:(p[0]||'').trim(),price:(p[1]||'').trim(),features:feats,cta:(p[3]||'').trim(),url:(p[4]||'').trim()};});}out.push(ob);});return out;}
          form.addEventListener('submit',function(){document.getElementById('ibJson').value=JSON.stringify(serist(list));dirty=false;});
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    public static function save_blocks($pk){
        if (!isset($_POST['blocks_json'])) return;
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $blocks = json_decode(wp_unslash($_POST['blocks_json']), true);
        if (!is_array($blocks)) return;
        $clean = [];
        foreach ($blocks as $b){ $c=self::clean_block($b); if($c) $clean[]=$c; }
        update_option('impacter_cms_blocks_'.$pk, wp_json_encode($clean));
    }

    public static function rich_allowed(){ $a=['class'=>true,'style'=>true]; return ['p'=>$a,'br'=>[],'span'=>$a,'strong'=>$a,'b'=>$a,'em'=>$a,'i'=>$a,'u'=>$a,'s'=>$a,'strike'=>$a,'sub'=>[],'sup'=>[],'ul'=>$a,'ol'=>$a,'li'=>$a,'h1'=>$a,'h2'=>$a,'h3'=>$a,'h4'=>$a,'blockquote'=>$a,'pre'=>$a,'div'=>$a,'a'=>['href'=>[],'target'=>[],'rel'=>[],'class'=>true],'img'=>['src'=>[],'alt'=>[],'width'=>[],'height'=>[],'style'=>true,'class'=>true]]; }

    public static function icons_map(){
        return [
            'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>',
            'send'=>'<path d="M22 2 11 13"/><path d="M22 2 15 22 11 13 2 9z"/>',
            'chat'=>'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'calendar'=>'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
            'phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.09 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.68 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.32 1.85.55 2.81.68A2 2 0 0 1 22 16.92z"/>',
            'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
            'download'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
            'book'=>'<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
            'document'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
            'check'=>'<path d="M20 6 9 17l-5-5"/>',
            'external'=>'<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
            'user'=>'<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'play'=>'<path d="M5 3l14 9-14 9V3z"/>',
            'search'=>'<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
            'location'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
            'clock'=>'<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'star'=>'<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
            'heart'=>'<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 1 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>',
        ];
    }
    public static function icon_svg($name){
        $m=self::icons_map(); $name=(string)$name; if($name===''||!isset($m[$name])) return '';
        return '<svg class="ib-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$m[$name].'</svg>';
    }
    public static function icon_labels(){
        return [['k'=>'arrow','label'=>'\u2192  Arrow (learn more)'],['k'=>'send','label'=>'\u2708  Send / submit'],['k'=>'chat','label'=>'\ud83d\udcac  Enquiry / chat'],['k'=>'calendar','label'=>'\ud83d\udcc5  Book a call'],['k'=>'phone','label'=>'\u260e  Phone / call'],['k'=>'mail','label'=>'\u2709  Email'],['k'=>'download','label'=>'\u2b07  Download'],['k'=>'book','label'=>'\ud83d\udcd6  Read / guide'],['k'=>'document','label'=>'\ud83d\udcc4  Document'],['k'=>'check','label'=>'\u2713  Confirm'],['k'=>'external','label'=>'\u2197  External link'],['k'=>'user','label'=>'\ud83d\udc64  Profile'],['k'=>'play','label'=>'\u25b6  Watch / play'],['k'=>'search','label'=>'\ud83d\udd0d  Search'],['k'=>'location','label'=>'\ud83d\udccd  Location'],['k'=>'clock','label'=>'\ud83d\udd51  Time'],['k'=>'star','label'=>'\u2605  Star'],['k'=>'heart','label'=>'\u2665  Heart']];
    }
    public static function norm_colors($h){ if(!is_string($h)||$h==='') return $h; return preg_replace_callback('/rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*[0-9.]+\s*)?\)/i', function($m){ return sprintf('#%02x%02x%02x', min(255,(int)$m[1]), min(255,(int)$m[2]), min(255,(int)$m[3])); }, $h); }
    public static function clean_block($b){
        if (!is_array($b) || empty($b['type'])) return null;
        $t = sanitize_key($b['type']); $x = ['type'=>$t];
        $align = in_array(($b['align'] ?? ''), ['left','center','right'], true) ? $b['align'] : 'left';
        if ($t=='heading'){ $x['text']=sanitize_text_field($b['text']??''); $x['size']=(($b['size']??'h2')=='h3')?'h3':'h2'; $x['align']=$align; }
        elseif ($t=='text'){ if(isset($b['html'])){ $a=['class'=>true,'style'=>true]; $al=['p'=>$a,'br'=>[],'span'=>$a,'strong'=>$a,'b'=>$a,'em'=>$a,'i'=>$a,'u'=>$a,'s'=>$a,'strike'=>$a,'sub'=>[],'sup'=>[],'ul'=>$a,'ol'=>$a,'li'=>$a,'h1'=>$a,'h2'=>$a,'h3'=>$a,'h4'=>$a,'blockquote'=>$a,'pre'=>$a,'div'=>$a,'a'=>['href'=>[],'target'=>[],'rel'=>[],'class'=>true],'img'=>['src'=>[],'alt'=>[],'width'=>[],'height'=>[],'style'=>true,'class'=>true]]; $x['html']=wp_kses(self::norm_colors($b['html']),$al); } else { $x['text']=sanitize_textarea_field($b['text']??''); $x['align']=$align; } }
        elseif ($t=='image'){
            $url = esc_url_raw($b['url'] ?? ''); $fid = $b['_id'] ?? '';
            if ($fid && !empty($_FILES['ibfile_'.$fid]['name'])){
                $up = wp_handle_upload($_FILES['ibfile_'.$fid], ['test_form'=>false,'mimes'=>['jpg|jpeg|jpe'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp']]);
                if (isset($up['url'])) $url = esc_url_raw($up['url']);
            }
            $x['url']=$url; $iw=$b['width']??'full'; $x['width']=in_array($iw,['s','m','full'],true)?$iw:'full'; $x['wpx']=max(0,(int)($b['wpx']??0)); $x['align']=$align; $x['rounded']=!empty($b['rounded'])?1:0;
        }
        elseif ($t=='button'){ $x['label']=sanitize_text_field($b['label']??''); $x['url']=esc_url_raw($b['url']??''); $x['style']=in_array(($b['style']??''),['primary','gold','ghost'],true)?$b['style']:'primary'; $ic=sanitize_key($b['icon']??''); $x['icon']=isset(self::icons_map()[$ic])?$ic:''; $x['align']=$align; }
        elseif ($t=='video'){ $x['url']=esc_url_raw($b['url']??''); }
        elseif ($t=='cards'){ $x['cols']=(($b['cols']??'3')=='2')?2:3; $it=[]; foreach(($b['items']??[]) as $i){ if(is_array($i)) $it[]=['title'=>sanitize_text_field($i['title']??''),'text'=>sanitize_text_field($i['text']??'')]; } $x['items']=$it; }
        elseif ($t=='stats'){ $it=[]; foreach(($b['items']??[]) as $i){ if(is_array($i)) $it[]=['num'=>sanitize_text_field($i['num']??''),'label'=>sanitize_text_field($i['label']??'')]; } $x['items']=$it; }
        elseif ($t=='spacer'){ $sz=$b['size']??'m'; $x['size']=in_array($sz,['s','m','l'],true)?$sz:'m'; }
        elseif ($t=='divider'){ }
        elseif ($t=='section'){
            $x['bg']=preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['bg']??''))?$b['bg']:'';
            $x['color']=preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['color']??''))?$b['color']:'';
            $pad=$b['pad']??'m'; $x['pad']=in_array($pad,['s','m','l'],true)?$pad:'m';
            $lay=$b['layout']??'stack'; $x['layout']=in_array($lay,['stack','split-left','split-right'],true)?$lay:'stack';
            $x['bgimg']=esc_url_raw($b['bgimg']??''); $x['bgvid']=esc_url_raw($b['bgvid']??''); $x['overlay']=max(0,min(100,(int)($b['overlay']??0)));
            $x['bg2']=preg_match('/^#[0-9a-fA-F]{3,8}$/',($b['bg2']??''))?$b['bg2']:''; $x['grad']=!empty($b['grad'])?1:0;
            $kids=[]; foreach(($b['children']??[]) as $ch){ $cc=self::clean_block($ch); if($cc)$kids[]=$cc; }
            $x['children']=$kids;
        }
        elseif ($t=='columns'){ $x['cols']=max(2,min(4,(int)($b['cols']??2))); $kids=[]; foreach(($b['children']??[]) as $ch){ $cc=self::clean_block($ch); if($cc)$kids[]=$cc; } $x['children']=$kids; $x['align']=$align; }
        elseif ($t=='accordion'){ $it=[]; foreach(($b['items']??[]) as $i){ if(is_array($i)){ $q=sanitize_text_field($i['q']??''); if($q!=='') $it[]=['q'=>$q,'a'=>sanitize_textarea_field($i['a']??'')]; } } $x['items']=$it; }
        elseif ($t=='tabs'){ $it=[]; foreach(($b['items']??[]) as $i){ if(is_array($i)){ $ti=sanitize_text_field($i['title']??''); if($ti!=='') $it[]=['title'=>$ti,'text'=>sanitize_textarea_field($i['text']??'')]; } } $x['items']=$it; }
        elseif ($t=='testimonial'){ $x['quote']=sanitize_textarea_field($b['quote']??''); $x['name']=sanitize_text_field($b['name']??''); $x['role']=sanitize_text_field($b['role']??''); $x['avatar']=esc_url_raw($b['avatar']??''); $x['align']=$align; }
        elseif ($t=='gallery'){ $x['cols']=max(2,min(4,(int)($b['cols']??3))); $im=[]; foreach(($b['images']??[]) as $u){ $u=esc_url_raw($u); if($u)$im[]=$u; } $x['images']=$im; }
        elseif ($t=='iconlist'){ $it=[]; foreach(($b['items']??[]) as $i){ if(is_array($i)){ $tx=sanitize_text_field($i['text']??''); if($tx!=='') $it[]=['icon'=>sanitize_text_field($i['icon']??''),'text'=>$tx]; } } $x['items']=$it; }
        elseif ($t=='pricing'){ $pl=[]; foreach(($b['plans']??[]) as $p){ if(!is_array($p))continue; $nm=sanitize_text_field($p['name']??''); $pr=sanitize_text_field($p['price']??''); if($nm===''&&$pr==='')continue; $ff=[]; foreach(($p['features']??[]) as $f){ $f=sanitize_text_field($f); if($f!=='')$ff[]=$f; } $pl[]=['name'=>$nm,'price'=>$pr,'desc'=>sanitize_text_field($p['desc']??''),'features'=>$ff,'cta'=>sanitize_text_field($p['cta']??''),'url'=>esc_url_raw($p['url']??''),'featured'=>!empty($p['featured'])?1:0]; } $x['plans']=$pl; }
        elseif ($t=='form'){ $sc=trim($b['shortcode']??''); $x['shortcode']=preg_match('/^\[(contact-form-7|newsletter|newsletter_form)\b/',$sc)?$sc:''; }
        elseif ($t=='richtext'){ $a=['class'=>true,'style'=>true]; $al=['p'=>$a,'br'=>[],'span'=>$a,'strong'=>$a,'b'=>$a,'em'=>$a,'i'=>$a,'u'=>$a,'s'=>$a,'strike'=>$a,'sub'=>[],'sup'=>[],'ul'=>$a,'ol'=>$a,'li'=>$a,'h1'=>$a,'h2'=>$a,'h3'=>$a,'h4'=>$a,'blockquote'=>$a,'pre'=>$a,'div'=>$a,'a'=>['href'=>[],'target'=>[],'rel'=>[],'class'=>true],'img'=>['src'=>[],'alt'=>[],'width'=>[],'height'=>[],'style'=>true,'class'=>true]]; $x['html']=wp_kses(self::norm_colors($b['html']??''),$al); }
        else return null;
        if(isset($b['offset'])) $x['offset']=max(-45,min(45,(int)$b['offset']));
        if(in_array(($b['mtop']??''),['s','m','l'],true)) $x['mtop']=$b['mtop'];
        if(in_array(($b['mbot']??''),['s','m','l'],true)) $x['mbot']=$b['mbot'];
        if(in_array(($b['anim']??''),['up','in','zoom'],true)) $x['anim']=$b['anim'];
        if(!empty($b['hidem'])) $x['hidem']=1;
        if(in_array(($b['fsize']??''),['s','l','xl'],true)) $x['fsize']=$b['fsize'];
        if(in_array(($b['weight']??''),['n','m','b'],true)) $x['weight']=$b['weight'];
        return $x;
    }

}

register_activation_hook(__FILE__, ['Impacter_Page_CMS','activate']);
register_deactivation_hook(__FILE__, ['Impacter_Page_CMS','deactivate']);
Impacter_Page_CMS::init();
