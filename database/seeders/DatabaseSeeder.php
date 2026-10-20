<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public function run():void {
  $badges=[
   ['id'=>'master','name'=>'Quiz Master','description'=>'Raih minimal 500 poin dalam satu permainan','icon'=>'🏆','xp_reward'=>100],
   ['id'=>'speed','name'=>'Speed Demon','description'=>'Jawab 3 soal berturut-turut dalam waktu di bawah 3 detik','icon'=>'⚡','xp_reward'=>100],
   ['id'=>'perfect','name'=>'Perfect Score','description'=>'Jawab seluruh soal dengan benar (minimal 5 soal)','icon'=>'🎯','xp_reward'=>200],
   ['id'=>'hero','name'=>'Knowledge Hero','description'=>'Kumpulkan total 5.000 XP','icon'=>'🌟','xp_reward'=>150],
   ['id'=>'comeback','name'=>'Comeback King','description'=>'Juara pertama dengan sisa 1 nyawa','icon'=>'👑','xp_reward'=>150]
  ];
  DB::table('badges')->upsert($badges,['id'],['name','description','icon','xp_reward']);
 }
}
