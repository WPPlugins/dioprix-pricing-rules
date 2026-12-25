<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/*
 * Deleting the Free edition never deletes data: rules (post type dlv_sdr_rule), their fields (_dlv_sdr_*),
 * settings (dlv_sdr_*_9a7c), statistics and dlv_sdr_data_version stay. They are shared with
 * Dioprix Pro (option dioprix_pro_installed) and with a later reinstall of the Free edition.
 */
