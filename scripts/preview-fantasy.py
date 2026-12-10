"""Local-only visual QA server. Synthetic fixtures; never connects to the database.

Run: python scripts/preview-fantasy.py
Open http://127.0.0.1:8016. Not a production entry point.
"""
from http.server import ThreadingHTTPServer, SimpleHTTPRequestHandler
from pathlib import Path
from datetime import datetime, timedelta, timezone
import json

ROOT = Path(__file__).resolve().parents[1]
USER = dict(id=7, name='Pemain Uji', email='qa@example.test', avatar='🧙‍♂️',
            xp=680, level=2, levelXp=180, totalQuizzes=3, wins=1,
            totalAnswers=15, correctAnswers=12)
BADGES = [dict(id='master', name='Quiz Master', description='Kumpulkan 500 poin dalam satu permainan.',
               icon='🏆', unlocked=True, new=True, xpReward=100)]
QUESTION = dict(id=501, index=0, total=5,
                question='Proses tumbuhan mengubah energi cahaya matahari menjadi energi kimia disebut apa?',
                options=['Fotosintesis', 'Respirasi', 'Fermentasi', 'Transpirasi'])
players = [dict(id=i, name=name, avatar=avatar, level=2, score=score, lives=3,
                correct=4, wrong=1, xpAwarded=120, isHost=i == 7)
           for i, name, avatar, score in [(7, 'Pemain Uji', '🧙‍♂️', 650),
                                         (8, 'Ksatria Pengetahuan', '⚔️', 480),
                                         (9, 'Ninja Pintar', '🥷', 310)]]
room = dict(id=42, code='TEST42', status='lobby', hostId=7, topic='Ilmu Pengetahuan Alam',
            difficulty='SEDANG', questionType='Pilihan Ganda', players=players,
            question=None, answer=None, currentQuestion=0, total=5, deadline=None,
            usedPowerups={'5050':False, 'hint':False, 'time':False},
            resumePowerups={'hint':None, 'hiddenOptions':[]}, badges=BADGES)

class PreviewHandler(SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=str(ROOT / 'public'), **kwargs)

    def send_json(self, payload):
        data = json.dumps({'ok':True, **payload}).encode()
        self.send_response(200)
        self.send_header('Content-Type', 'application/json')
        self.send_header('Content-Length', str(len(data)))
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):
        if self.path.startswith('/api.php'):
            self.send_json(dict(user=USER, csrf='visual-qa-only', pusher={'enabled':False}))
        elif self.path.split('?')[0] == '/':
            data = (ROOT / 'resources/views/edufight.blade.php').read_text(encoding='utf-8')
            data = data.replace('{{ csrf_token() }}', 'visual-qa-only')
            data = data.replace('<title>EduFight', '<title>[VISUAL QA] EduFight')
            data = data.encode()
            self.send_response(200)
            self.send_header('Content-Type', 'text/html; charset=utf-8')
            self.send_header('Content-Length', str(len(data)))
            self.end_headers()
            self.wfile.write(data)
        else:
            super().do_GET()

    def do_POST(self):
        from urllib.parse import urlparse, parse_qs
        action = parse_qs(urlparse(self.path).query).get('action',[''])[0]
        data = json.loads(self.rfile.read(int(self.headers.get('Content-Length',0))) or '{}')
        if action == 'resume-room':
            self.send_json({'room':None})
        elif action == 'generate':
            self.send_json(dict(quizId=1, questions=[{**QUESTION, 'correctIndex':0}]*5))
        elif action in ['create-room', 'join-room']:
            room.update(status='lobby', question=None, answer=None)
            self.send_json({'room':{'id':42}})
        elif action == 'start-room':
            room.update(status='playing', question=QUESTION,
                        deadline=(datetime.now(timezone.utc)+timedelta(minutes=5)).isoformat())
            self.send_json({})
        elif action == 'room-state':
            room['serverTime'] = datetime.now(timezone.utc).isoformat()
            self.send_json({'room':room})
        elif action == 'submit-answer':
            answer = dict(selectedIndex=data.get('selectedIndex',0), correct=True, points=150,
                          correctIndex=0, explanation='Fotosintesis menggunakan energi matahari untuk menghasilkan makanan.')
            room['answer'] = answer
            room['status'] = 'finished'
            self.send_json({'answer':answer})
        elif action == 'history':
            self.send_json({'answers':[dict(question=QUESTION['question'], options=QUESTION['options'],
                correctChoice='Fotosintesis', userChoice='Fotosintesis', correct=True, timeMs=2200,
                points=150, explanation='Fotosintesis mengubah energi cahaya menjadi energi kimia.')] * 5})
        elif action == 'badges':
            self.send_json({'badges':BADGES})
        elif action == 'profile':
            self.send_json({'user':USER})
        else:
            self.send_json({})

if __name__ == '__main__':
    print('Visual QA fixtures only: http://127.0.0.1:8016', flush=True)
    ThreadingHTTPServer(('127.0.0.1', 8016), PreviewHandler).serve_forever()
