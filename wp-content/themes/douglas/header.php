<!DOCTYPE HTML>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">
	<meta name="format-detection" content="telephone=no">
	<title><?php wp_title(); ?></title>
	<!-- Fonts -->
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<link
		href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap"
		rel="stylesheet" />

	<!-- GSAP -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/SplitText.min.js"></script>
	<?php wp_head(); ?>

</head>

<body <?php body_class(""); ?>>
	<main>
		<nav id="navbar">
			<div class="container nav-inner">
				<span class="nav-logo-text" style="
												font-family: var(--font-serif);
												font-size: 1.4rem;
												letter-spacing: 0.1em;
												color: var(--white);
										"><?php echo esc_html(get_field('header_logo_text', 'option') ?: 'DSA'); ?></span>

				<ul class="nav-links">
					<?php if (have_rows('header_nav_items', 'option')) : ?>
						<?php while (have_rows('header_nav_items', 'option')) : the_row(); ?>
							<li><a href="<?php echo esc_url(get_sub_field('url')); ?>"><?php echo esc_html(get_sub_field('label')); ?></a></li>
						<?php endwhile; ?>
					<?php endif; ?>
					<li>
						<a href="<?php echo esc_url(get_field('header_cta_url', 'option') ?: 'https://wa.me/5548999999999'); ?>"
							class="btn-nav"><?php echo esc_html(get_field('header_cta_label', 'option') ?: 'Consulta'); ?></a>
					</li>
				</ul>
			</div>
		</nav>