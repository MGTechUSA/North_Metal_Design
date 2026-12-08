<?php
/**
 * Multi-step quote configurator (progressive enhancement: one long form without JS).
 */
defined( 'ABSPATH' ) || exit;
$cats   = nmd_categories();
$pre    = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore
$ref    = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : ''; // phpcs:ignore
$svc    = isset( $_GET['service'] ) ? sanitize_text_field( wp_unslash( $_GET['service'] ) ) : ''; // phpcs:ignore
$sent   = isset( $_GET['sent'] ); // phpcs:ignore
$err    = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : ''; // phpcs:ignore
$types  = array_merge( wp_list_pluck( $cats, 'name' ), array( 'Safe Closet', 'Stairs', 'Gates', 'Commercial fit-out', 'Repair', 'Something else' ) );
$types  = array_values( array_unique( $types ) );
$mats   = get_posts( array( 'post_type' => 'nmd_material_item', 'posts_per_page' => 12, 'orderby' => 'menu_order', 'order' => 'ASC', 'fields' => 'ids' ) );
$maxmb  = (int) nmd_opt( 'max_upload_mb', 10 );
?>
<form class="form quote-form" id="form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-form data-steps novalidate>
	<?php nmd_form_guard_fields( 'quote' ); ?>
	<div class="form-status" role="status" aria-live="polite" data-form-status <?php echo ( $sent || $err ) ? '' : 'hidden'; ?>>
		<?php echo $sent ? 'Thank you — your quote request is in. ' . esc_html( nmd_opt( 'response_promise' ) ) : esc_html( $err ); ?>
	</div>

	<ol class="steps-nav mono" aria-label="Progress" data-steps-nav>
		<li aria-current="step"><span>01</span> Project</li>
		<li><span>02</span> Details</li>
		<li><span>03</span> Contact</li>
	</ol>

	<fieldset class="fstep" data-step-panel="0">
		<legend>What are we building?</legend>
		<div class="chips chips-radio" role="radiogroup" aria-label="Project type">
			<?php foreach ( $types as $i => $t ) : ?>
				<label class="chip"><input type="radio" name="project_type" value="<?php echo esc_attr( $t ); ?>" <?php checked( strtolower( $pre ), strtolower( $t ) ); ?> required><span><?php echo esc_html( $t ); ?></span></label>
			<?php endforeach; ?>
		</div>
		<div class="fgrid">
			<div class="field"><label for="q-sector">Property type</label>
				<select id="q-sector" name="sector"><option value="">Select…</option><option>Residential</option><option>Commercial</option><option>Restaurant / hospitality</option><option>Industrial</option></select>
			</div>
			<div class="field"><label for="q-location">Project city / ZIP</label><input id="q-location" name="location" type="text" autocomplete="postal-code" placeholder="e.g. Dallas, TX"></div>
			<div class="field full"><label>Services needed</label>
				<div class="chips">
					<?php foreach ( array( 'Design', 'Fabrication', 'Installation' ) as $s ) : ?>
						<label class="chip"><input type="checkbox" name="services[]" value="<?php echo esc_attr( $s ); ?>" <?php checked( ! $svc || stripos( $svc, $s ) !== false || 'Fabrication' === $s ); ?>><span><?php echo esc_html( $s ); ?></span></label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</fieldset>

	<fieldset class="fstep" data-step-panel="1">
		<legend>Tell us the details</legend>
		<div class="fgrid">
			<div class="field full"><label for="q-desc">Describe the project <abbr title="required">*</abbr></label><textarea id="q-desc" name="description" rows="5" required maxlength="5000" placeholder="What it is, where it goes, the look you want…"><?php echo $ref ? esc_textarea( 'Inspired by: ' . $ref . "\n" ) : ''; ?></textarea></div>
			<div class="field"><label for="q-dim">Approximate size</label><input id="q-dim" name="dimensions" type="text" placeholder="e.g. 12 ft long × 42 in high"></div>
			<div class="field"><label for="q-finish">Finish</label>
				<select id="q-finish" name="finish"><option value="">Not sure yet</option><option>Powder coat — black</option><option>Powder coat — color</option><option>Brushed / satin</option><option>Polished</option><option>Raw / clear coat</option><option>Patina</option></select>
			</div>
			<div class="field full"><label>Materials</label>
				<div class="chips">
					<?php foreach ( $mats as $m ) : ?>
						<label class="chip"><input type="checkbox" name="materials[]" value="<?php echo esc_attr( get_the_title( $m ) ); ?>"><span><?php echo esc_html( get_the_title( $m ) ); ?></span></label>
					<?php endforeach; ?>
					<label class="chip"><input type="checkbox" name="materials[]" value="Not sure"><span>Not sure</span></label>
				</div>
			</div>
			<div class="field"><label for="q-time">Timeline</label>
				<select id="q-time" name="timeline"><option value="">Select…</option><option>As soon as possible</option><option>1–3 months</option><option>3–6 months</option><option>Just exploring</option></select>
			</div>
			<div class="field"><label for="q-budget">Budget range (optional)</label>
				<select id="q-budget" name="budget"><option value="">Prefer not to say</option><option>Under $2,500</option><option>$2,500 – $10,000</option><option>$10,000 – $25,000</option><option>$25,000 – $50,000</option><option>$50,000+</option></select>
			</div>
			<div class="field full">
				<label for="q-files">Photos, sketches or plans</label>
				<div class="drop" data-drop>
					<?php echo nmd_icon( 'upload' ); // phpcs:ignore ?>
					<p><strong>Drop files here</strong> or <span class="u">browse</span><br><span class="mono">JPG, PNG, HEIC, PDF, DWG, DXF · up to 6 files · <?php echo (int) $maxmb; ?> MB each</span></p>
					<input id="q-files" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.heic,.pdf,.dwg,.dxf">
				</div>
				<ul class="drop-list" data-drop-list></ul>
			</div>
		</div>
	</fieldset>

	<fieldset class="fstep" data-step-panel="2">
		<legend>How do we reach you?</legend>
		<div class="fgrid">
			<div class="field"><label for="q-name">Name <abbr title="required">*</abbr></label><input id="q-name" name="name" type="text" autocomplete="name" required maxlength="120"></div>
			<div class="field"><label for="q-email">E-mail <abbr title="required">*</abbr></label><input id="q-email" name="email" type="email" autocomplete="email" required maxlength="160"></div>
			<div class="field"><label for="q-phone">Phone</label><input id="q-phone" name="phone" type="tel" autocomplete="tel" maxlength="40"></div>
			<div class="field"><label for="q-pref">Preferred contact</label><select id="q-pref" name="preferred_contact"><option>Phone call</option><option>Text message</option><option>E-mail</option></select></div>
			<div class="field full check"><input id="q-consent" name="consent" type="checkbox" value="yes" required><label for="q-consent">I agree that North Metal Design may use this information to prepare my estimate (<a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>">privacy</a>).</label></div>
		</div>
	</fieldset>

	<div class="step-actions">
		<button class="btn ghost" type="button" data-prev hidden>← Back</button>
		<button class="btn hot btn-lg" type="button" data-next hidden>Continue →</button>
		<button class="btn hot btn-lg magnetic" type="submit" data-submit><span>Send quote request</span><?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></button>
	</div>
</form>
