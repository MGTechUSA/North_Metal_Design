<?php
/**
 * Contact form.
 */
defined( 'ABSPATH' ) || exit;
$sent = isset( $_GET['sent'] ); // phpcs:ignore
$err  = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : ''; // phpcs:ignore
?>
<form class="form" id="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-form novalidate>
	<?php nmd_form_guard_fields( 'contact' ); ?>
	<div class="form-status" role="status" aria-live="polite" data-form-status <?php echo ( $sent || $err ) ? '' : 'hidden'; ?>>
		<?php echo $sent ? 'Thank you — your message is in. ' . esc_html( nmd_opt( 'response_promise' ) ) : esc_html( $err ); ?>
	</div>
	<div class="fgrid">
		<div class="field"><label for="c-name">Name <abbr title="required">*</abbr></label><input id="c-name" name="name" type="text" autocomplete="name" required maxlength="120"></div>
		<div class="field"><label for="c-email">E-mail <abbr title="required">*</abbr></label><input id="c-email" name="email" type="email" autocomplete="email" required maxlength="160"></div>
		<div class="field"><label for="c-phone">Phone</label><input id="c-phone" name="phone" type="tel" autocomplete="tel" maxlength="40"></div>
		<div class="field"><label for="c-topic">Topic</label>
			<select id="c-topic" name="topic">
				<option>New project</option><option>Existing project</option><option>Safe Closet</option><option>Custom fence</option><option>Online store order</option><option>Careers</option><option>Other</option>
			</select>
		</div>
		<div class="field full"><label for="c-msg">Message <abbr title="required">*</abbr></label><textarea id="c-msg" name="message" rows="6" required maxlength="5000"></textarea></div>
		<div class="field full check"><input id="c-consent" name="consent" type="checkbox" value="yes" required><label for="c-consent">I agree that North Metal Design may use this information to reply to me (<a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>">privacy</a>).</label></div>
	</div>
	<button class="btn hot btn-lg magnetic" type="submit" data-submit><span>Send message</span><?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></button>
</form>
