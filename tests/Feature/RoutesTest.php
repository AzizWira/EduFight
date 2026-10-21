<?php
namespace Tests\Feature;
use Tests\TestCase;
class RoutesTest extends TestCase {
 public function test_homepage_shows_edufight():void { $this->get('/')->assertOk()->assertSee('EduFight'); }
 public function test_unauthenticated_user_cannot_create_room():void {
  $this->postJson('/api.php?action=create-room',['quizId'=>1])->assertUnauthorized()->assertJson(['ok'=>false]);
 }
 public function test_guest_cannot_probe_active_rooms():void {
  $this->postJson('/api.php?action=resume-room',['preferredRoomId'=>1])->assertUnauthorized();
 }
 public function test_unknown_post_action_returns_unauthorized_when_logged_out():void {
  $this->postJson('/api.php?action=join-room',['code'=>'ABCDE1'])->assertUnauthorized();
 }
}
