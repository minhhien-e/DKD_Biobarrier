<?php
class SeoMetaRepository implements SeoMetaRepositoryInterface
{
    public function __construct(private PDO $pdo) {}
    public function findAll(): array { return array_map(fn($r) => $this->hydrate($r), $this->pdo->query('SELECT * FROM seo_metas ORDER BY page_key')->fetchAll()); }
    public function findById(int $id): ?SeoMeta { $s=$this->pdo->prepare('SELECT * FROM seo_metas WHERE id=:id'); $s->execute([':id'=>$id]); $r=$s->fetch(); return $r ? $this->hydrate($r) : null; }
    public function findByPageKey(string $key): ?SeoMeta { $s=$this->pdo->prepare('SELECT * FROM seo_metas WHERE page_key=:key AND is_active=1 LIMIT 1'); $s->execute([':key'=>$key]); $r=$s->fetch(); return $r ? $this->hydrate($r) : null; }
    public function save(array $d, ?int $id=null): bool { if($id){$s=$this->pdo->prepare('UPDATE seo_metas SET page_key=:k,title=:t,description=:d,keywords=:kw,canonical_url=:c,robots=:r,og_title=:ot,og_description=:od,og_image=:oi,is_active=:a WHERE id=:id');$d[':id']=$id;}else{$s=$this->pdo->prepare('INSERT INTO seo_metas(page_key,title,description,keywords,canonical_url,robots,og_title,og_description,og_image,is_active) VALUES(:k,:t,:d,:kw,:c,:r,:ot,:od,:oi,:a)');} return $s->execute([':k'=>$d['page_key'],':t'=>$d['title'],':d'=>$d['description'],':kw'=>$d['keywords'],':c'=>$d['canonical_url'],':r'=>$d['robots'],':ot'=>$d['og_title'],':od'=>$d['og_description'],':oi'=>$d['og_image'],':a'=>$d['is_active'], ...($id ? [':id'=>$id] : [])]); }
    public function delete(int $id): bool { $s=$this->pdo->prepare('DELETE FROM seo_metas WHERE id=:id'); return $s->execute([':id'=>$id]); }
    private function hydrate(array $r): SeoMeta { return new SeoMeta((int)$r['id'], $r['page_key'], $r['title'], $r['description'], $r['keywords'], $r['canonical_url'], $r['robots'], $r['og_title'], $r['og_description'], $r['og_image'], (bool)$r['is_active']); }
}
