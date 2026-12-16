<?php

namespace Give\Tests\Unit\LegacyDonors;

use Give\Donors\Models\Donor;
use Give\Tests\TestCase;
use Give\Tests\TestTraits\RefreshDatabase;
use Give_Donor;

/**
 * Donor notes must keep their backslashes when they are saved.
 *
 * @since TBD
 *
 * @covers \Give_Donor::add_note
 * @covers ::give_donor_save_note
 */
final class DonorNoteBackslashesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @since TBD
     */
    public function setUp(): void
    {
        parent::setUp();

        if (!function_exists('give_donor_save_note')) {
            require_once GIVE_PLUGIN_DIR . 'includes/admin/donors/donor-actions.php';
        }
    }

    /**
     * @since TBD
     */
    public function tearDown(): void
    {
        set_current_screen('front');

        parent::tearDown();
    }

    /**
     * @since TBD
     */
    public function testAddNoteKeepsBackslashes(): void
    {
        $donor = new Give_Donor(Donor::factory()->create()->id);

        $donor->add_note('C:\\path\\file');

        $notes = implode("\n", (new Give_Donor($donor->id))->get_notes());
        $this->assertStringContainsString(' - C:\\path\\file', $notes);
    }

    /**
     * The handler gets the request after give_post_actions() has unslashed it.
     *
     * @since TBD
     */
    public function testSaveNoteHandlerKeepsBackslashes(): void
    {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            // An earlier test in this process defined DOING_AJAX, and the handler would exit.
            $this->markTestSkipped('DOING_AJAX is defined, so the handler would exit.');
        }

        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        set_current_screen('dashboard');
        $donorId = Donor::factory()->create()->id;
        // Errors set by earlier tests stay in the session and would stop the handler.
        give_clear_errors();

        $newNote = give_donor_save_note([
            'donor_note' => 'C:\\path\\file',
            'customer_id' => $donorId,
            'add_donor_note_nonce' => wp_create_nonce('add-donor-note'),
        ]);

        $this->assertStringEndsWith(' - C:\\path\\file', $newNote);
        $notes = implode("\n", (new Give_Donor($donorId))->get_notes());
        $this->assertStringContainsString(' - C:\\path\\file', $notes);
    }
}
