import * as THREE from 'three';

export interface BenchZone {
  x: number;
  z: number;
  rot: number;
  seatY: number;
}

export interface WorldEnvironment {
  scene: THREE.Scene;
  islandGroup: THREE.Group;
  fireLight: THREE.PointLight;
  fireMesh: THREE.Mesh;
  benchZones: BenchZone[];
}

export function buildWorld(scene: THREE.Scene, isMobile: boolean): WorldEnvironment {
  const islandGroup = new THREE.Group();

  // Expanded Island Radius (36m)
  const groundGeo = new THREE.CylinderGeometry(36, 30, 3.5, 32);
  const groundMat = new THREE.MeshStandardMaterial({ color: 0x3d7042, roughness: 0.8, flatShading: true });
  const groundMesh = new THREE.Mesh(groundGeo, groundMat);
  groundMesh.position.y = -1.75;
  groundMesh.receiveShadow = !isMobile;
  islandGroup.add(groundMesh);

  // Floating Underside Rock Base
  const rockBaseGeo = new THREE.ConeGeometry(32, 14, 18);
  const rockBaseMat = new THREE.MeshStandardMaterial({ color: 0x22262c, roughness: 0.9, flatShading: true });
  const rockBase = new THREE.Mesh(rockBaseGeo, rockBaseMat);
  rockBase.position.y = -10.5;
  rockBase.rotation.x = Math.PI;
  islandGroup.add(rockBase);

  // Common Materials
  const stoneMat = new THREE.MeshStandardMaterial({ color: 0x5a5e69, roughness: 0.9, flatShading: true });
  const darkStoneMat = new THREE.MeshStandardMaterial({ color: 0x3a3d45, roughness: 0.95, flatShading: true });
  const logMat = new THREE.MeshStandardMaterial({ color: 0x5a3d28, roughness: 0.8, flatShading: true });
  const woodPlankMat = new THREE.MeshStandardMaterial({ color: 0x7c5335, roughness: 0.7, flatShading: true });
  const darkWoodMat = new THREE.MeshStandardMaterial({ color: 0x422817, roughness: 0.8, flatShading: true });
  const lanternGlowMat = new THREE.MeshBasicMaterial({ color: 0xffe28a });
  const grassBladeMat = new THREE.MeshStandardMaterial({ color: 0x4fa856, roughness: 0.85, flatShading: true });
  const flowerYellowMat = new THREE.MeshBasicMaterial({ color: 0xffd13b });
  const flowerPinkMat = new THREE.MeshBasicMaterial({ color: 0xff6584 });
  const flowerCyanMat = new THREE.MeshBasicMaterial({ color: 0x4dd0e1 });
  const tentCanvasMat = new THREE.MeshStandardMaterial({ color: 0xe0d6bc, roughness: 0.85, flatShading: true });

  // 1. Central Campfire stones & logs
  for (let i = 0; i < 8; i++) {
    const angle = (i / 8) * Math.PI * 2;
    const stone = new THREE.Mesh(new THREE.DodecahedronGeometry(0.38), stoneMat);
    stone.position.set(Math.cos(angle) * 1.5, 0.15, Math.sin(angle) * 1.5);
    stone.castShadow = !isMobile;
    stone.receiveShadow = !isMobile;
    islandGroup.add(stone);
  }

  for (let i = 0; i < 3; i++) {
    const log = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.14, 1.4, 6), logMat);
    log.rotation.z = Math.PI / 3;
    log.rotation.y = (i * Math.PI) / 3;
    log.position.set(0, 0.2, 0);
    log.castShadow = !isMobile;
    islandGroup.add(log);
  }

  const fireGeo = new THREE.ConeGeometry(0.65, 1.3, 5);
  const fireMat = new THREE.MeshBasicMaterial({ color: 0xff7b00 });
  const fireMesh = new THREE.Mesh(fireGeo, fireMat);
  fireMesh.position.set(0, 0.65, 0);
  islandGroup.add(fireMesh);

  // Campfire Light
  const fireLight = new THREE.PointLight(0xff6a00, 2.8, 14, 1.6);
  fireLight.position.set(0, 1.2, 0);
  fireLight.castShadow = false;
  scene.add(fireLight);

  // 2. Stone Pathways
  const pathCoordinates: [number, number][] = [
    [0, 2.5], [0.3, 4.0], [0.8, 5.8], [1.2, 7.5], [1.8, 9.5], [2.6, 11.5], [3.5, 13.5], [4.5, 15.5], [5.5, 17.5],
    [-2.5, 0], [-4.2, -0.4], [-6.0, -0.6], [-8.0, -1.0], [-10.2, -1.2], [-12.5, -1.8], [-15.0, -2.5], [-17.5, -3.2],
    [2.6, -0.5], [4.5, -1.2], [6.8, -1.8], [9.2, -2.2], [11.8, -3.0], [14.5, -3.8], [17.5, -4.5],
    [-0.5, -2.5], [-1.0, -4.5], [-1.4, -6.8], [-1.8, -9.2], [-2.0, -11.8], [-2.2, -14.5], [-2.5, -17.5]
  ];

  pathCoordinates.forEach(([px, pz], idx) => {
    const stoneSize = 0.65 + ((idx % 3) * 0.12);
    const stepStone = new THREE.Mesh(new THREE.CylinderGeometry(stoneSize, stoneSize * 1.1, 0.12, 7), darkStoneMat);
    stepStone.position.set(px, 0.04, pz);
    stepStone.rotation.y = (idx * 0.7);
    stepStone.receiveShadow = !isMobile;
    islandGroup.add(stepStone);
  });

  // 3. Pond & Pier
  const pondGroup = new THREE.Group();
  pondGroup.position.set(-19, 0, -4);

  const waterGeo = new THREE.CylinderGeometry(6.2, 6.2, 0.18, 24);
  const waterMat = new THREE.MeshStandardMaterial({
    color: 0x228be6,
    roughness: 0.15,
    metalness: 0.2,
    transparent: true,
    opacity: 0.88,
    flatShading: true,
  });
  const waterMesh = new THREE.Mesh(waterGeo, waterMat);
  waterMesh.position.y = 0.05;
  pondGroup.add(waterMesh);

  for (let i = 0; i < 16; i++) {
    const angle = (i / 16) * Math.PI * 2;
    const r = 6.2 + (Math.sin(i * 3) * 0.35);
    const pStone = new THREE.Mesh(new THREE.DodecahedronGeometry(0.55 + (i % 3) * 0.15), stoneMat);
    pStone.position.set(Math.cos(angle) * r, 0.25, Math.sin(angle) * r);
    pStone.rotation.set(angle, angle * 0.5, 0);
    pStone.castShadow = !isMobile;
    pondGroup.add(pStone);
  }

  const dock = new THREE.Group();
  for (let i = 0; i < 5; i++) {
    const plank = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.12, 0.5), woodPlankMat);
    plank.position.set(0, 0.2, -1.2 + i * 0.58);
    plank.castShadow = !isMobile;
    dock.add(plank);
  }
  for (let x of [-0.7, 0.7]) {
    for (let z of [-0.9, 1.3]) {
      const post = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 0.7, 6), darkWoodMat);
      post.position.set(x, 0.1, z);
      dock.add(post);
    }
  }
  dock.position.set(3.5, 0, 0);
  dock.rotation.y = Math.PI / 2;
  pondGroup.add(dock);

  for (let i = 0; i < 5; i++) {
    const lpAngle = (i / 5) * Math.PI * 2 + 0.3;
    const lpDist = 2.5 + (i % 3) * 0.8;
    const lilypad = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.45, 0.04, 8), new THREE.MeshStandardMaterial({ color: 0x2f9e44, roughness: 0.7 }));
    lilypad.position.set(Math.cos(lpAngle) * lpDist, 0.12, Math.sin(lpAngle) * lpDist);
    pondGroup.add(lilypad);
  }
  islandGroup.add(pondGroup);

  // 4. Campsite Canvas Tent
  const campGroup = new THREE.Group();
  campGroup.position.set(6, 0, 19);

  const tentGeo = new THREE.ConeGeometry(2.8, 3.2, 4);
  const tentMesh = new THREE.Mesh(tentGeo, tentCanvasMat);
  tentMesh.position.y = 1.6;
  tentMesh.rotation.y = Math.PI / 4;
  tentMesh.scale.set(1.1, 1.0, 1.4);
  tentMesh.castShadow = !isMobile;
  campGroup.add(tentMesh);

  const tentMat = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.05, 1.0), new THREE.MeshStandardMaterial({ color: 0xd97706 }));
  tentMat.position.set(0, 0.03, 1.8);
  campGroup.add(tentMat);

  const tentDeck = new THREE.Mesh(new THREE.BoxGeometry(4.2, 0.16, 4.6), woodPlankMat);
  tentDeck.position.set(0, 0.08, 0.2);
  campGroup.add(tentDeck);
  islandGroup.add(campGroup);

  // 5. Gazebo Relaxation Pavilion
  const gazeboGroup = new THREE.Group();
  gazeboGroup.position.set(-14, 0, 16);

  const gazeboFloor = new THREE.Mesh(new THREE.CylinderGeometry(3.6, 3.8, 0.25, 6), woodPlankMat);
  gazeboFloor.position.y = 0.125;
  gazeboGroup.add(gazeboFloor);

  for (let i = 0; i < 6; i++) {
    const gAngle = (i / 6) * Math.PI * 2;
    const pillar = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.14, 2.6, 6), darkWoodMat);
    pillar.position.set(Math.cos(gAngle) * 3.0, 1.4, Math.sin(gAngle) * 3.0);
    pillar.castShadow = !isMobile;
    gazeboGroup.add(pillar);
  }

  const gazeboRoof = new THREE.Mesh(new THREE.ConeGeometry(4.2, 1.8, 6), new THREE.MeshStandardMaterial({ color: 0x8b3a2b, roughness: 0.7, flatShading: true }));
  gazeboRoof.position.y = 3.5;
  gazeboRoof.castShadow = !isMobile;
  gazeboGroup.add(gazeboRoof);

  const gLantern = new THREE.Mesh(new THREE.DodecahedronGeometry(0.3), lanternGlowMat);
  gLantern.position.y = 2.4;
  gazeboGroup.add(gLantern);
  islandGroup.add(gazeboGroup);

  // 6. Lantern Posts
  function createLanternPost(x: number, z: number) {
    const postGroup = new THREE.Group();
    postGroup.position.set(x, 0, z);

    const post = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.14, 3.2, 6), darkWoodMat);
    post.position.y = 1.6;
    post.castShadow = !isMobile;
    postGroup.add(post);

    const arm = new THREE.Mesh(new THREE.BoxGeometry(0.7, 0.1, 0.1), darkWoodMat);
    arm.position.set(0.25, 3.0, 0);
    postGroup.add(arm);

    const lanternCap = new THREE.Mesh(new THREE.ConeGeometry(0.28, 0.2, 5), darkStoneMat);
    lanternCap.position.set(0.5, 2.85, 0);
    postGroup.add(lanternCap);

    const bulb = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.32, 0.24), lanternGlowMat);
    bulb.position.set(0.5, 2.6, 0);
    postGroup.add(bulb);

    const bulbLight = new THREE.PointLight(0xffd27d, 1.2, 8, 1.8);
    bulbLight.position.set(0.5, 2.5, 0);
    bulbLight.castShadow = false;
    postGroup.add(bulbLight);

    return postGroup;
  }

  islandGroup.add(createLanternPost(2.8, 4.5));
  islandGroup.add(createLanternPost(-5.2, -0.8));
  islandGroup.add(createLanternPost(5.5, -2.2));
  islandGroup.add(createLanternPost(-1.8, -5.5));
  islandGroup.add(createLanternPost(7.5, 16.5));
  islandGroup.add(createLanternPost(-15.5, -2.0));
  islandGroup.add(createLanternPost(-11.5, 14.5));
  islandGroup.add(createLanternPost(17.5, 8.5));

  // 7. Rocks & Boulders
  function createRockCluster(x: number, z: number, scale = 1) {
    const cluster = new THREE.Group();
    cluster.position.set(x, 0, z);

    const r1 = new THREE.Mesh(new THREE.DodecahedronGeometry(1.1 * scale), stoneMat);
    r1.position.set(0, 0.7 * scale, 0);
    r1.rotation.set(0.3, 0.5, 0.1);
    r1.castShadow = !isMobile;
    r1.receiveShadow = !isMobile;
    cluster.add(r1);

    const r2 = new THREE.Mesh(new THREE.DodecahedronGeometry(0.7 * scale), darkStoneMat);
    r2.position.set(0.8 * scale, 0.45 * scale, 0.4 * scale);
    r2.rotation.set(-0.2, 0.8, 0.4);
    cluster.add(r2);

    const r3 = new THREE.Mesh(new THREE.DodecahedronGeometry(0.5 * scale), stoneMat);
    r3.position.set(-0.7 * scale, 0.3 * scale, -0.5 * scale);
    cluster.add(r3);

    return cluster;
  }

  islandGroup.add(createRockCluster(-18, -16, 1.5));
  islandGroup.add(createRockCluster(19, -15, 1.3));
  islandGroup.add(createRockCluster(22, 14, 1.6));
  islandGroup.add(createRockCluster(-22, 12, 1.4));
  islandGroup.add(createRockCluster(12, 24, 1.2));
  islandGroup.add(createRockCluster(-25, -2, 1.1));
  islandGroup.add(createRockCluster(25, -5, 1.4));

  // 8. Grass & Flowers
  function createGrassTuft(x: number, z: number) {
    const tuft = new THREE.Group();
    tuft.position.set(x, 0, z);
    for (let i = 0; i < 4; i++) {
      const blade = new THREE.Mesh(new THREE.ConeGeometry(0.08, 0.45 + (i % 2) * 0.15, 4), grassBladeMat);
      blade.position.set((i - 1.5) * 0.12, 0.22, 0);
      blade.rotation.z = (i - 1.5) * 0.18;
      blade.rotation.y = (i * Math.PI) / 3;
      tuft.add(blade);
    }
    return tuft;
  }

  function createFlowerPatch(x: number, z: number, colorType: 'yellow' | 'pink' | 'cyan') {
    const patch = new THREE.Group();
    patch.position.set(x, 0, z);
    const mat = colorType === 'yellow' ? flowerYellowMat : colorType === 'pink' ? flowerPinkMat : flowerCyanMat;

    for (let i = 0; i < 5; i++) {
      const fAngle = (i / 5) * Math.PI * 2;
      const fDist = 0.2 + (i % 2) * 0.25;

      const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.35, 4), grassBladeMat);
      stem.position.set(Math.cos(fAngle) * fDist, 0.175, Math.sin(fAngle) * fDist);
      patch.add(stem);

      const petal = new THREE.Mesh(new THREE.DodecahedronGeometry(0.12), mat);
      petal.position.set(Math.cos(fAngle) * fDist, 0.36, Math.sin(fAngle) * fDist);
      patch.add(petal);
    }
    return patch;
  }

  const grassLocs: [number, number][] = [
    [2, 3], [-3, -2], [4, -4], [-5, 4], [7, 6], [-8, 2], [10, -8], [-12, -7],
    [14, 5], [-15, 8], [8, 14], [-9, 15], [16, -12], [-14, -18], [20, 8], [-20, 6],
    [12, -18], [-8, -22], [5, 24], [-12, 22], [22, -8], [-24, 18], [26, 6], [18, 18]
  ];
  grassLocs.forEach(([gx, gz]) => islandGroup.add(createGrassTuft(gx, gz)));

  const flowerLocs: [number, number, 'yellow' | 'pink' | 'cyan'][] = [
    [3.5, -2.5, 'yellow'], [-4.2, 3.2, 'pink'], [5.5, 3.8, 'cyan'],
    [12.5, -4.5, 'yellow'], [-14.5, 3.5, 'cyan'], [15.5, 6.5, 'pink'],
    [-10.5, 11.5, 'yellow'], [9.5, 12.5, 'cyan'], [-18.5, 6.5, 'pink'],
    [18.5, -6.5, 'cyan'], [-6.5, -12.5, 'yellow'], [7.5, -14.5, 'pink'],
    [14.5, 18.5, 'yellow'], [-16.5, 20.5, 'cyan'], [-12.5, -14.5, 'pink']
  ];
  flowerLocs.forEach(([fx, fz, fc]) => islandGroup.add(createFlowerPatch(fx, fz, fc)));

  // 9. Trees
  function createLowPolyTree(x: number, z: number, scale = 1) {
    const tree = new THREE.Group();
    const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.25 * scale, 0.4 * scale, 2.2 * scale, 6), logMat);
    trunk.position.y = 1.1 * scale;
    trunk.castShadow = !isMobile;
    tree.add(trunk);

    const leafMat = new THREE.MeshStandardMaterial({ color: 0x2e6f40, roughness: 0.8, flatShading: true });
    for (let i = 0; i < 3; i++) {
      const leaf = new THREE.Mesh(new THREE.ConeGeometry((1.8 - i * 0.4) * scale, (1.6 - i * 0.2) * scale, 6), leafMat);
      leaf.position.y = (2.2 + i * 0.9) * scale;
      leaf.castShadow = !isMobile;
      leaf.receiveShadow = !isMobile;
      tree.add(leaf);
    }
    tree.position.set(x, 0, z);
    return tree;
  }

  function createRoundOakTree(x: number, z: number, scale = 1) {
    const tree = new THREE.Group();
    const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.3 * scale, 0.45 * scale, 2.4 * scale, 6), logMat);
    trunk.position.y = 1.2 * scale;
    trunk.castShadow = !isMobile;
    tree.add(trunk);

    const oakMat = new THREE.MeshStandardMaterial({ color: 0x3b854e, roughness: 0.75, flatShading: true });
    const canopy1 = new THREE.Mesh(new THREE.DodecahedronGeometry(1.8 * scale), oakMat);
    canopy1.position.set(0, 3.0 * scale, 0);
    canopy1.castShadow = !isMobile;
    tree.add(canopy1);

    const canopy2 = new THREE.Mesh(new THREE.DodecahedronGeometry(1.2 * scale), oakMat);
    canopy2.position.set(0.7 * scale, 3.6 * scale, 0.4 * scale);
    canopy2.castShadow = !isMobile;
    tree.add(canopy2);

    tree.position.set(x, 0, z);
    return tree;
  }

  islandGroup.add(createLowPolyTree(-8, -4, 1.2));
  islandGroup.add(createLowPolyTree(7, -6, 1.4));
  islandGroup.add(createLowPolyTree(9, 3, 1.1));
  islandGroup.add(createLowPolyTree(-6, 7, 1.3));
  islandGroup.add(createLowPolyTree(-2, -9, 1.0));
  islandGroup.add(createLowPolyTree(-14, -12, 1.5));
  islandGroup.add(createLowPolyTree(16, -8, 1.4));
  islandGroup.add(createLowPolyTree(18, 12, 1.3));
  islandGroup.add(createLowPolyTree(-20, 8, 1.4));
  islandGroup.add(createLowPolyTree(-10, 24, 1.5));
  islandGroup.add(createLowPolyTree(20, 20, 1.6));
  islandGroup.add(createLowPolyTree(8, -20, 1.4));
  islandGroup.add(createLowPolyTree(-22, -10, 1.3));
  islandGroup.add(createLowPolyTree(25, -2, 1.4));

  islandGroup.add(createRoundOakTree(14, -2, 1.3));
  islandGroup.add(createRoundOakTree(-12, -3, 1.2));
  islandGroup.add(createRoundOakTree(12, 12, 1.4));
  islandGroup.add(createRoundOakTree(-8, -16, 1.3));
  islandGroup.add(createRoundOakTree(18, -16, 1.2));
  islandGroup.add(createRoundOakTree(-24, 16, 1.4));

  // 10. Benches
  const benchZones: BenchZone[] = [
    { x: 3.2, z: 1.5, rot: -Math.PI / 4, seatY: 0.62 },
    { x: -3.2, z: 1.5, rot: Math.PI / 4, seatY: 0.62 },
    { x: 0, z: -3.5, rot: 0, seatY: 0.62 },
    { x: -13.5, z: -4.0, rot: Math.PI / 2, seatY: 0.62 },
    { x: -14.0, z: 18.2, rot: 0, seatY: 0.62 },
    { x: -14.0, z: 13.8, rot: Math.PI, seatY: 0.62 },
    { x: 9.5, z: 17.0, rot: -Math.PI / 3, seatY: 0.62 },
    { x: 16.0, z: -4.0, rot: -Math.PI / 2, seatY: 0.62 },
    { x: -2.5, z: -16.0, rot: Math.PI, seatY: 0.62 },
  ];

  function createBench(x: number, z: number, rotationY: number) {
    const bench = new THREE.Group();
    const seat = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.15, 0.7), woodPlankMat);
    seat.position.y = 0.55;
    seat.castShadow = !isMobile;
    bench.add(seat);

    const backrest = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.5, 0.1), woodPlankMat);
    backrest.position.set(0, 0.85, -0.3);
    backrest.castShadow = !isMobile;
    bench.add(backrest);

    const legGeo = new THREE.BoxGeometry(0.15, 0.55, 0.6);
    const leg1 = new THREE.Mesh(legGeo, stoneMat);
    leg1.position.set(-0.8, 0.275, 0);
    const leg2 = leg1.clone();
    leg2.position.x = 0.8;
    bench.add(leg1, leg2);

    bench.position.set(x, 0, z);
    bench.rotation.y = rotationY;
    return bench;
  }

  benchZones.forEach((b) => islandGroup.add(createBench(b.x, b.z, b.rot)));

  scene.add(islandGroup);

  return {
    scene,
    islandGroup,
    fireLight,
    fireMesh,
    benchZones,
  };
}
